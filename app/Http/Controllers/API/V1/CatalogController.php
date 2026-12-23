<?php

namespace App\Http\Controllers\API\V1;

use App\Models\Category;
use App\Services\CatalogAvailability;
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
                    if ($request->boolean('available_variant') && config('taj_catalog.enabled')) {
                        $v->whereExists(function ($stock) {
                            $stock->selectRaw('1')->fromSub(CatalogAvailability::rows(),'w')
                                ->whereColumn('w.product_id','product_variants.product_id')
                                ->whereColumn('w.product_variant_id','product_variants.id')
                                ->groupBy('w.product_variant_id')->havingRaw('SUM(w.qte)>0');
                        });
                    }
                    if ($request->filled('size')) $v->where('product_variants.name', $request->size);
                    if ($request->filled('color')) $v->where('product_variants.color', $request->color);
                });
            })
            ->when($request->boolean('in_stock'), function ($q) {
                $q->where($this->stockSubquery(), '>', 0);
            });

        if ($request->filled('catalog_options')) {
            \App\Services\TajCatalog::filter($query, $request->input('catalog_options'));
        }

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

    private function catalogPhoto($images, &$used)
    {
        $fallback = null;
        foreach ($images as $image) {
            foreach (explode(',', (string) $image) as $file) {
                $file = trim($file);
                if (!$file || $file === 'no-image.png' || basename($file) !== $file ||
                    !is_file(public_path('images/products/'.$file))) continue;
                $url = asset('images/products/'.rawurlencode($file));
                $fallback = $fallback ?: $url;
                if (!isset($used[$url])) {
                    $used[$url] = true;
                    return $url;
                }
            }
        }
        return $fallback;
    }

    public function discovery()
    {
        abort_unless(\App\Services\TajCatalog::ready(), 404);
        $visible = $this->visibleProducts()->select('products.id');
        $used = $covers = $collections = [];
        $images = DB::table('products')->whereIn('id', clone $visible)
            ->whereNotNull('image')->where('image', '<>', 'no-image.png')->where('image', '<>', '')
            ->orderByDesc('id')->get(['category_id','image'])->groupBy('category_id');
        foreach ($images as $id => $rows) {
            $covers[$id] = $this->catalogPhoto($rows->pluck('image'), $used);
        }
        $manual = DB::table('taj_product_options as po')
            ->join('taj_catalog_options as o','o.id','=','po.option_id')->where('o.field','collection')
            ->join('products as p','p.id','=','po.product_id')->whereIn('p.id', clone $visible)
            ->orderByDesc('p.id')->get(['po.option_id','p.image'])->groupBy('option_id');
        $groups = \App\Services\TajCatalog::form(null,true)['groups'];
        foreach ($groups as $group) {
            if ($group['key'] !== 'collection') continue;
            foreach ($group['items'] as $item) {
                if (\App\Services\TajCatalog::automatic($item)) {
                    $q = clone $visible;
                    \App\Services\TajCatalog::filter($q, (string) $item->id);
                    $photos = $q->orderByRaw("CASE WHEN products.image IS NULL OR products.image IN ('','no-image.png') THEN 1 ELSE 0 END")
                        ->orderByDesc('products.id')->limit(12)->select('products.image')->get()->pluck('image');
                } else {
                    $photos = $manual->get($item->id, collect())->pluck('image');
                }
                if ($photos->isEmpty()) continue;
                $cover = null;
                if (\App\Services\TajCatalog::automatic($item)) {
                    $rule = $item->rule_key ?? $item->en;
                    $coverPath = config('taj_catalog.collection_covers', [])[$rule] ?? null;
                    if ($coverPath && is_file(public_path($coverPath))) {
                        $cover = asset($coverPath);
                    }
                }
                $collections[] = ['id'=>$item->id,'ar'=>$item->ar,'en'=>$item->en,
                    'image'=>$item->image ?: ($cover ?: $this->catalogPhoto($photos, $used))];
            }
        }
        $variants = DB::table('product_variants as v')
            ->joinSub(CatalogAvailability::rows(),'w',function ($join) {
                $join->on('w.product_variant_id','=','v.id')->on('w.product_id','=','v.product_id');
            })->whereNull('v.deleted_at')
            ->whereIn('v.product_id',(clone $visible)->where('products.is_variant',1))
            ->groupBy('v.id','v.name','v.color')->havingRaw('SUM(w.qte)>0')
            ->get(['v.name','v.color'])->unique(function ($v) { return json_encode([$v->name,$v->color]); })->values();
        return $this->success(['covers'=>(object)$covers,'collections'=>$collections,'variants'=>$variants]);
    }

    private function recommendations(Product $product, $selected)
    {
        $query = $this->visibleProducts()->where('products.id','<>',$product->id)
            ->where($this->stockSubquery(),'>',0);
        $ids = $selected->pluck('id');
        if ($ids->isEmpty() && !$product->category_id) return [];
        $query->where(function ($q) use ($ids,$product) {
            if ($product->category_id) $q->where('products.category_id',$product->category_id);
            if ($ids->isNotEmpty()) {
                $q->orWhereIn('products.id',DB::table('taj_product_options')->select('product_id')->whereIn('option_id',$ids));
            }
        });
        if ($ids->isNotEmpty()) {
            $query->select('products.*')->selectSub(DB::table('taj_product_options')->selectRaw('COUNT(*)')
                ->whereColumn('product_id','products.id')->whereIn('option_id',$ids),'matching_options')
                ->orderByDesc('matching_options');
        }
        if ($product->sub_category_id) $query->orderByRaw('CASE WHEN products.sub_category_id=? THEN 0 ELSE 1 END',[$product->sub_category_id]);
        $used = [];
        return $query->orderByRaw("CASE WHEN products.image IS NULL OR products.image IN ('','no-image.png') THEN 1 ELSE 0 END")
            ->orderByDesc('products.id')->limit(4)->get()->map(function ($p) use (&$used) {
                return ['id'=>$p->id,'name'=>$p->name,'image'=>$this->catalogPhoto([$p->image],$used),
                    'final_price'=>$this->priceFor($p)['final_price'],'currency'=>config('api_v1.currency')];
            })->values();
    }

    // One product with all its images and its variants (size/color) with stock.
    public function product($id)
    {
        $product = $this->visibleProducts()
            ->with(['category:id,name,deleted_at', 'sub_category:id,name,deleted_at', 'sub_sub_category:id,name,deleted_at', 'brand:id,name', 'unitSale:id,name,ShortName', 'reels'])
            ->addSelect(['stock' => $this->stockSubquery()])
            ->findOrFail($id);

        $data = $this->presentProduct($product);
        if (\App\Services\TajCatalog::ready()) {
            $values = DB::table('taj_product_options as po')->join('taj_catalog_options as o','o.id','=','po.option_id')
                ->where('po.product_id',$product->id)->where('o.field','<>','collection')
                ->orderBy('o.id')->get(['o.id','o.field','o.ar','o.en']);
            $labels = \App\Services\TajCatalog::fields();
            $data['attributes'] = [];
            foreach ($values->groupBy('field') as $key => $entries) {
                if (!isset($labels[$key])) continue;
                $data['attributes'][] = ['ar'=>[$labels[$key][0],$entries->pluck('ar')->implode('، ')],
                    'en'=>[$labels[$key][1],$entries->pluck('en')->implode(', ')]];
            }
            $data['similar'] = $this->recommendations($product,$values);
        }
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

        $stock = DB::query()->fromSub(CatalogAvailability::rows(),'available')
            ->whereIn('product_id', $productIds)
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
        return CatalogAvailability::forProduct();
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
