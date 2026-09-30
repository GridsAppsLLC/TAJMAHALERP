<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductReel;
use App\Services\BunnyStreamService;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * «التحكم بالموبايل»: links Bunny videos to existing products for the app's reels.
 * The reel only stores the video and the product — price, stock and sizes are read
 * from the product, so the dashboard never edits them here.
 */
class MobileReelController extends BaseController
{
    public function index(Request $request, BunnyStreamService $bunny)
    {
        $this->authorizeAdmin($request);

        $reels = ProductReel::with(['product' => function ($query) {
            $query->select('id', 'name', 'code', 'price', 'image', 'is_active', 'deleted_at')
                ->addSelect(['stock' => $this->stockSubquery()]);
        }])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->search);
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'LIKE', "%{$search}%")
                        ->orWhereHas('product', function ($productQuery) use ($search) {
                            $productQuery->where('name', 'LIKE', "%{$search}%")
                                ->orWhere('code', 'LIKE', "%{$search}%");
                        });
                });
            })
            ->ordered()
            ->get()
            ->map(function ($reel) use ($bunny) {
                return $this->formatReel($reel, $bunny);
            });

        return response()->json(['reels' => $reels]);
    }

    public function store(Request $request, BunnyStreamService $bunny)
    {
        $this->authorizeAdmin($request);
        $data = $this->validateReel($request);
        $videoId = $this->resolveVideo($data['video'], $bunny);

        $reel = ProductReel::create([
            'product_id' => $data['product_id'],
            'bunny_video_id' => $videoId,
            'title' => $data['title'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => $data['sort_order'] ?? 0,
            'created_by' => Auth::id(),
        ]);

        return response()->json(['success' => true, 'id' => $reel->id]);
    }

    public function update(Request $request, BunnyStreamService $bunny, $id)
    {
        $this->authorizeAdmin($request);
        $reel = ProductReel::findOrFail($id);
        $data = $this->validateReel($request);

        // Only re-check Bunny when the link actually points at a different video.
        $videoId = $bunny->parseVideoId($data['video']);
        if ($videoId !== $reel->bunny_video_id) {
            $videoId = $this->resolveVideo($data['video'], $bunny, $reel->id);
        }

        $reel->update([
            'product_id' => $data['product_id'],
            'bunny_video_id' => $videoId,
            'title' => $data['title'] ?? null,
            'is_active' => $data['is_active'] ?? $reel->is_active,
            'sort_order' => $data['sort_order'] ?? $reel->sort_order,
        ]);

        return response()->json(['success' => true, 'id' => $reel->id]);
    }

    // Removes the reel from the app only; the video stays in Bunny and the product in the POS.
    public function destroy(Request $request, $id)
    {
        $this->authorizeAdmin($request);
        ProductReel::findOrFail($id)->delete();

        return response()->json(['success' => true]);
    }

    // Product picker: search by name or barcode.
    public function products(Request $request)
    {
        $this->authorizeAdmin($request);

        $search = trim((string) $request->input('search', ''));
        $products = Product::query()
            ->select('id', 'name', 'code', 'price', 'image')
            ->addSelect(['stock' => $this->stockSubquery()])
            ->whereNull('deleted_at')
            ->where(function ($query) {
                $query->where('is_active', 1)->orWhereNull('is_active');
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'LIKE', "%{$search}%")->orWhere('code', 'LIKE', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(function ($product) {
                return $this->formatProduct($product);
            });

        return response()->json(['products' => $products]);
    }

    private function validateReel(Request $request)
    {
        $data = $request->validate([
            'video' => 'required|string|max:500',
            'product_id' => 'required|integer',
            'title' => 'nullable|string|max:192',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0|max:100000',
        ], [
            'video.required' => 'رابط الفيديو مطلوب.',
            'product_id.required' => 'اختر المنتج المرتبط بالفيديو.',
        ]);
        $data['product_id'] = $this->assertProductExists($data['product_id']);

        return $data;
    }

    private function assertProductExists($productId)
    {
        $exists = Product::whereKey($productId)->whereNull('deleted_at')->exists();
        if (!$exists) {
            throw ValidationException::withMessages(['product_id' => ['المنتج غير موجود.']]);
        }

        return (int) $productId;
    }

    // Parses the pasted link, rejects duplicates, then confirms the video with Bunny.
    private function resolveVideo(string $input, BunnyStreamService $bunny, $ignoreReelId = null)
    {
        $videoId = $bunny->parseVideoId($input);
        if (!$videoId) {
            throw ValidationException::withMessages(['video' => ['الرابط لا يحتوي على معرّف فيديو من Bunny.']]);
        }

        $duplicate = ProductReel::where('bunny_video_id', $videoId)
            ->when($ignoreReelId, function ($query) use ($ignoreReelId) {
                $query->where('id', '!=', $ignoreReelId);
            })
            ->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['video' => ['هذا الفيديو مضاف مسبقاً كريل آخر.']]);
        }

        $bunny->assertPlayable($videoId);

        return $videoId;
    }

    private function formatReel(ProductReel $reel, BunnyStreamService $bunny)
    {
        $product = $reel->product;
        $visible = $product && $product->deleted_at === null && ($product->is_active === null || (int) $product->is_active === 1);

        return [
            'id' => $reel->id,
            'bunny_video_id' => $reel->bunny_video_id,
            'title' => $reel->title,
            'is_active' => $reel->is_active,
            'sort_order' => $reel->sort_order,
            'video_url' => $bunny->playUrl($reel->bunny_video_id),
            'thumbnail_url' => $bunny->thumbnailUrl($reel->bunny_video_id),
            'product' => $product ? $this->formatProduct($product) : null,
            // Why the app might not be showing it, so the dashboard can say so.
            'product_visible' => $visible,
            'created_at' => optional($reel->created_at)->toDateTimeString(),
        ];
    }

    private function formatProduct(Product $product)
    {
        $image = explode(',', (string) $product->image)[0];

        return [
            'id' => $product->id,
            'name' => $product->name,
            'code' => $product->code,
            'price' => (float) $product->price,
            'stock' => (float) $product->stock,
            'image' => $image !== '' && $image !== 'no-image.png' ? asset('images/products/' . rawurlencode($image)) : null,
        ];
    }

    private function stockSubquery()
    {
        return DB::table('product_warehouse')
            ->selectRaw('COALESCE(SUM(qte), 0)')
            ->whereColumn('product_warehouse.product_id', 'products.id')
            ->whereNull('product_warehouse.deleted_at');
    }

    private function authorizeAdmin(Request $request)
    {
        if (!$request->user('api') || !$request->user('api')->hasAdminFeatureAccess()) {
            abort(403);
        }
    }
}
