<?php

namespace App\Http\Controllers\API\V1;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductReel;
use App\Models\ProductVariant;
use App\Models\SubCategory;
use App\Models\SubSubCategory;
use App\Services\BunnyStreamService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Read-only catalog for the online store and mobile app: categories, products, prices and reels.
 * Never exposes cost, notes or per-warehouse data — only what a customer may see.
 */
class CatalogController extends Controller
{
    const MAX_PER_PAGE = 50;
    const MAX_PRICE_IDS = 100;

    private $bunny;

    public function __construct(BunnyStreamService $bunny)
    {
        $this->bunny = $bunny;
    }

    // Category tree: category → sub categories → sub-sub categories, each with its active product count.
    public function categories()
    {
        $categories = Category::whereNull('deleted_at')->orderBy('name')->get(['id', 'name']);
        $subs = SubCategory::whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'category_id'])->groupBy('category_id');
        $subSubs = SubSubCategory::whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'sub_category_id'])->groupBy('sub_category_id');

        $counts = function ($column) {
            return $this->visibleProducts()->groupBy($column)->select($column, DB::raw('COUNT(*) as total'))->pluck('total', $column);
        };
        $categoryCounts = $counts('category_id');
        $subCounts = $counts('sub_category_id');
        $subSubCounts = $counts('sub_sub_category_id');

        $data = $categories->map(function ($category) use ($subs, $subSubs, $categoryCounts, $subCounts, $subSubCounts) {
            return [
                'id' => $category->id,
                'name' => $category->name,
                'products_count' => (int) ($categoryCounts[$category->id] ?? 0),
                'sub_categories' => collect($subs->get($category->id, []))->map(function ($sub) use ($subSubs, $subCounts, $subSubCounts) {
                    return [
                        'id' => $sub->id,
                        'name' => $sub->name,
                        'products_count' => (int) ($subCounts[$sub->id] ?? 0),
                        'sub_sub_categories' => collect($subSubs->get($sub->id, []))->map(function ($subSub) use ($subSubCounts) {
                            return [
                                'id' => $subSub->id,
                                'name' => $subSub->name,
                                'products_count' => (int) ($subSubCounts[$subSub->id] ?? 0),
                            ];
                        })->values(),
                    ];
                })->values(),
            ];
        })->values();

        return $this->success($data);
    }

    // Paginated product list with filters. `page` is 1-based.
    public function products(Request $request)
    {
        $this->validate($request, [
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:' . self::MAX_PER_PAGE,
            'category_id' => 'nullable|integer',
            'sub_category_id' => 'nullable|integer',
            'sub_sub_category_id' => 'nullable|integer',
            'search' => 'nullable|string|max:100',
            'min_price' => 'nullable|numeric|min:0',
            'ids' => 'nullable|string|max:1000|regex:/^[0-9]+(?:,[0-9]+)*$/',
            'size' => 'nullable|string|max:60',
            'color' => 'nullable|string|max:60',
            'max_price' => 'nullable|numeric|min:0',
            'in_stock' => 'nullable|boolean',
            'sort' => 'nullable|in:newest,price_asc,price_desc,name',
        ]);

        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 20);

        $query = $this->visibleProducts()
            ->with(['category:id,name,deleted_at', 'sub_category:id,name,deleted_at', 'sub_sub_category:id,name,deleted_at', 'reels'])
            ->addSelect(['stock' => $this->stockSubquery()])
            ->when($request->filled('ids'), function ($q) use ($request) {
                $q->whereIn('products.id', array_map('intval', explode(',', $request->ids)));
            })
            ->when($request->filled('category_id'), function ($q) use ($request) {
                $q->where('category_id', $request->category_id);
            })
            ->when($request->filled('sub_category_id'), function ($q) use ($request) {
                $q->where('sub_category_id', $request->sub_category_id);
            })
            ->when($request->filled('sub_sub_category_id'), function ($q) use ($request) {
                $q->where('sub_sub_category_id', $request->sub_sub_category_id);
            })
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . addcslashes($request->search, '%_\\') . '%';
                $q->where(function ($q) use ($term) {
                    $q->where('name', 'LIKE', $term)->orWhere('code', 'LIKE', $term);
                });
            })
            ->when($request->filled('min_price'), function ($q) use ($request) {
                $q->where('price', '>=', $request->min_price);
            })
            ->when($request->filled('max_price'), function ($q) use ($request) {
                $q->where('price', '<=', $request->max_price);
            })
            ->when($request->filled('size') || $request->filled('color'), function ($q) use ($request) {
                $q->whereExists(function ($v) use ($request) {
                    $v->selectRaw('1')->from('product_variants')->whereColumn('product_variants.product_id', 'products.id')->whereNull('product_variants.deleted_at');
                    if ($request->filled('size')) $v->where('product_variants.name', $request->size);
                    if ($request->filled('color')) $v->where('product_variants.color', $request->color);
                });
            })
            ->when($request->boolean('in_stock'), function ($q) {
                $q->where($this->stockSubquery(), '>', 0);
            });

        switch ($request->input('sort', 'newest')) {
            case 'price_asc':
                $query->orderBy('price')->orderByDesc('id');
                break;
            case 'price_desc':
                $query->orderByDesc('price')->orderByDesc('id');
                break;
            case 'name':
                $query->orderBy('name')->orderByDesc('id');
                break;
            default:
                $featured = $this->storeProductIds('featured_ids');
                if ($featured) $query->orderByRaw('CASE WHEN products.id IN (' . implode(',', $featured) . ') THEN 0 ELSE 1 END');
                $query->orderByDesc('id');
        }

        $total = (clone $query)->count();
        $products = $query->forPage($page, $perPage)->get();

        return $this->success($products->map(function ($product) {
            return $this->presentProduct($product);
        })->values(), 200, [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'has_more' => $page * $perPage < $total,
        ]);
    }

    // One product with all its images and its variants (size/color) with stock.
    public function product($id)
    {
        $product = $this->visibleProducts()
            ->with(['category:id,name,deleted_at', 'sub_category:id,name,deleted_at', 'sub_sub_category:id,name,deleted_at', 'brand:id,name', 'unitSale:id,name,ShortName', 'reels'])
            ->addSelect(['stock' => $this->stockSubquery()])
            ->findOrFail($id);

        $data = $this->presentProduct($product);
        $data['images'] = $this->imageUrls($product->image);
        $data['brand'] = $product->brand ? ['id' => $product->brand->id, 'name' => $product->brand->name] : null;
        $data['unit'] = $product->unitSale ? $product->unitSale->ShortName : null;
        $data['variants'] = $product->is_variant ? $this->variantsFor([$product->id])->get($product->id, []) : [];
        $data['reels'] = $product->reels->map(function ($reel) {
            return $this->presentReelMedia($reel);
        })->values();

        return $this->success($data);
    }

    // Reels feed for the app: each video with its product (price, stock, sizes) so the
    // reel itself can add to the bag. Reels of hidden or deleted products are left out.
    public function reels(Request $request)
    {
        $this->validate($request, [
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:' . self::MAX_PER_PAGE,
        ]);

        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 10);

        $query = ProductReel::active()
            ->whereHas('product', function ($q) {
                $q->whereNotIn('products.id', $this->storeProductIds('hidden_ids'))->whereNull('products.deleted_at')->where(function ($q) {
                    $q->where('products.is_active', 1)->orWhereNull('products.is_active');
                });
            })
            ->ordered();

        $total = (clone $query)->count();
        $reels = $query->forPage($page, $perPage)->get();

        $productIds = $reels->pluck('product_id')->unique()->values()->all();
        $products = $this->visibleProducts()
            ->with(['category:id,name,deleted_at', 'sub_category:id,name,deleted_at', 'sub_sub_category:id,name,deleted_at'])
            ->addSelect(['stock' => $this->stockSubquery()])
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');
        $variants = $this->variantsFor($products->where('is_variant', 1)->keys()->all());

        $data = $reels->map(function ($reel) use ($products, $variants) {
            $product = $products[$reel->product_id];
            $presented = $this->presentProduct($product);
            unset($presented['reel']);
            $presented['variants'] = $variants->get($product->id, []);

            return $this->presentReelMedia($reel) + [
                'title' => $reel->title ?: $product->name,
                'product' => $presented,
            ];
        })->values();

        return $this->success($data, 200, [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'has_more' => $page * $perPage < $total,
        ]);
    }

    // Current prices and stock for a set of products, e.g. to refresh a cart: ?ids=1,2,3
    public function prices(Request $request)
    {
        $this->validate($request, ['ids' => 'required|string|max:1000']);

        $ids = collect(explode(',', $request->ids))
            ->map(function ($id) {
                return trim($id);
            })
            ->filter(function ($id) {
                return ctype_digit($id);
            })
            ->map(function ($id) {
                return (int) $id;
            })
            ->unique()
            ->take(self::MAX_PRICE_IDS)
            ->values();

        $products = $ids->isEmpty() ? collect() : $this->visibleProducts()
            ->addSelect(['stock' => $this->stockSubquery()])
            ->whereIn('id', $ids)
            ->get();

        return $this->success($products->map(function ($product) {
            $price = $this->priceFor($product);

            return [
                'id' => $product->id,
                'price' => $price['price'],
                'final_price' => $price['final_price'],
                'currency' => config('api_v1.currency'),
                'stock' => (float) $product->stock,
                'in_stock' => $product->stock > 0,
            ];
        })->values());
    }

    // Products a customer may see: not deleted and not deactivated in the dashboard.
    private function storeProductIds($key)
    {
        $disk = Storage::disk('local');
        if (!$disk->exists('taj-store-settings.json')) return [];
        $settings = json_decode($disk->get('taj-store-settings.json'), true);
        return array_values(array_unique(array_filter(array_map('intval', explode(',', (string) ($settings[$key] ?? ''))))));
    }

    private function visibleProducts()
    {
        return Product::query()
            ->select('products.id', 'products.code', 'products.name', 'products.price', 'products.TaxNet', 'products.tax_method',
                'products.image', 'products.is_variant', 'products.category_id', 'products.sub_category_id',
                'products.sub_sub_category_id', 'products.brand_id', 'products.unit_sale_id', 'products.created_at')
            ->whereNull('products.deleted_at')
            ->whereNotIn('products.id', $this->storeProductIds('hidden_ids'))
            ->where(function ($q) {
                $q->where('products.is_active', 1)->orWhereNull('products.is_active');
            });
    }

    // Variants (size/color) with their stock, grouped by product id.
    private function variantsFor(array $productIds)
    {
        if (empty($productIds)) {
            return collect();
        }

        $stock = DB::table('product_warehouse')
            ->whereIn('product_id', $productIds)
            ->whereNull('deleted_at')
            ->whereNotNull('product_variant_id')
            ->groupBy('product_variant_id')
            ->select('product_variant_id', DB::raw('SUM(qte) as qty'))
            ->pluck('qty', 'product_variant_id');

        return ProductVariant::whereIn('product_id', $productIds)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get(['id', 'product_id', 'name', 'color'])
            ->groupBy('product_id')
            ->map(function ($variants) use ($stock) {
                return $variants->map(function ($variant) use ($stock) {
                    $qty = (float) ($stock[$variant->id] ?? 0);

                    return [
                        'id' => $variant->id,
                        'name' => $variant->name,
                        'color' => $variant->color,
                        'stock' => $qty,
                        'in_stock' => $qty > 0,
                    ];
                })->values();
            });
    }

    private function presentReelMedia(ProductReel $reel)
    {
        return [
            'id' => $reel->id,
            'video_url' => $this->bunny->playUrl($reel->bunny_video_id),
            'hls_url' => $this->bunny->hlsUrl($reel->bunny_video_id),
            'thumbnail_url' => $this->bunny->thumbnailUrl($reel->bunny_video_id),
        ];
    }

    // Total quantity across all warehouses (and variants).
    private function stockSubquery()
    {
        return DB::table('product_warehouse')
            ->selectRaw('COALESCE(SUM(qte), 0)')
            ->whereColumn('product_warehouse.product_id', 'products.id')
            ->whereNull('product_warehouse.deleted_at');
    }

    private function presentProduct(Product $product)
    {
        $images = $this->imageUrls($product->image);
        $price = $this->priceFor($product);
        $stock = (float) $product->stock;

        return [
            'id' => $product->id,
            'code' => $product->code,
            'name' => $product->name,
            'price' => $price['price'],
            'final_price' => $price['final_price'],
            'currency' => config('api_v1.currency'),
            'image' => $images[0] ?? null,
            'stock' => $stock,
            'in_stock' => $stock > 0,
            'has_variants' => (bool) $product->is_variant,
            // Video-first: when set, show this reel instead of the photos.
            'reel' => $product->relationLoaded('reels') && $product->reels->isNotEmpty()
                ? $this->presentReelMedia($product->reels->first())
                : null,
            'category' => $this->ref($product->category),
            'sub_category' => $this->ref($product->sub_category),
            'sub_sub_category' => $this->ref($product->sub_sub_category),
        ];
    }

    // `price` as entered in the dashboard; `final_price` is what the customer pays (tax added when it is exclusive).
    private function priceFor(Product $product)
    {
        $price = round((float) $product->price, 2);
        $taxRate = (float) $product->TaxNet;
        $exclusive = (string) $product->tax_method === '1';

        return [
            'price' => $price,
            'final_price' => $exclusive && $taxRate > 0 ? round($price * (1 + $taxRate / 100), 2) : $price,
        ];
    }

    // Images are stored comma-separated in products.image, files under public/images/products.
    private function imageUrls($image)
    {
        return collect(explode(',', (string) $image))
            ->map(function ($name) {
                return trim($name);
            })
            ->filter(function ($name) {
                return $name !== '' && $name !== 'no-image.png';
            })
            ->map(function ($name) {
                return asset('images/products/' . rawurlencode($name));
            })
            ->values()
            ->all();
    }

    // Categories are soft-deleted by hand (no SoftDeletes trait), so a product can still point at a deleted one.
    private function ref($model)
    {
        return $model && $model->deleted_at === null ? ['id' => $model->id, 'name' => $model->name] : null;
    }
}
