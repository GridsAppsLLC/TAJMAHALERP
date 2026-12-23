<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\TajCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TajCatalogController extends Controller
{
    private function access(Request $request)
    {
        abort_unless($request->user() && $request->user()->statut && $request->user()->hasAdminFeatureAccess(), 403);
        abort_unless(TajCatalog::manageable(), 404);
    }

    private function reject($message)
    {
        throw ValidationException::withMessages(['catalog' => $message]);
    }


    public function index(Request $request)
    {
        $this->access($request);
        TajCatalog::managerLocale($request);
        $tab = $request->input('tab','fields');
        $fields = TajCatalog::fields();
        $request->validate(['q'=>'nullable|string|max:80','category'=>'nullable|integer',
            'tab'=>'nullable|in:fields,collection,bulk','embed'=>'nullable|in:pos','lang'=>'nullable|in:ar,en','coverage'=>'nullable|in:missing,assigned',
            'visibility'=>'nullable|in:all,visible,hidden','media'=>'nullable|in:with,without',
            'attribute'=>['nullable','string',Rule::in(array_diff(array_keys($fields), ['collection']))]], TajCatalog::validationMessages());
        $limits = TajCatalog::constraints();
        $categories = DB::table('categories')->whereNull('deleted_at')->orderBy('name')->pluck('name','id');
        $groups = DB::table('taj_catalog_options')->orderBy('position')->orderBy('id')->get()->groupBy('field');
        $counts = DB::table('taj_product_options')->selectRaw('option_id, COUNT(*) as n')->groupBy('option_id')->pluck('n','option_id');
        $products = null;
        $assignedOptions = collect();
        $visibleTotal = $visibleAssigned = 0;
        $hiddenIds = [];
        if ($tab === 'bulk') {
            $this->authorize('update', Product::class);
            $disk = Storage::disk('local');
            $settings = $disk->exists('taj-store-settings.json') ? json_decode($disk->get('taj-store-settings.json'), true) : [];
            $hiddenIds = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) ($settings['hidden_ids'] ?? ''))))));
            $visibleScope = function ($query) use ($hiddenIds) {
                return $query->whereNotIn('products.id', $hiddenIds)->where(function ($q) {
                    $q->where('products.is_active', 1)->orWhereNull('products.is_active');
                });
            };
            $attributeLinks = DB::table('taj_product_options as po')
                ->join('taj_catalog_options as o','o.id','=','po.option_id')
                ->whereColumn('po.product_id','products.id')->where('o.field','<>','collection');
            $visible = $visibleScope(DB::table('products')->whereNull('deleted_at'));
            $visibleTotal = (clone $visible)->count();
            $visibleAssigned = (clone $visible)->addWhereExistsQuery((clone $attributeLinks)->selectRaw('1'))->count();
            $coverageLinks = clone $attributeLinks;
            if ($request->filled('attribute')) {
                $coverageLinks->where('o.field', $request->attribute);
            }
            // The legacy image column is a comma-separated list with an optional placeholder.
            $mediaExpression = "TRIM(REPLACE(REPLACE(COALESCE(products.image, ''), 'no-image.png', ''), ',', ''))";
            $products = DB::table('products')->whereNull('deleted_at')
                ->select(['id','name','code','category_id','image','is_active'])
                ->selectSub((clone $attributeLinks)->selectRaw('COUNT(DISTINCT o.field)'), 'attribute_count')
                ->when($request->media === 'with', function ($q) use ($mediaExpression) {
                    $q->whereRaw($mediaExpression . ' <> ?', ['']);
                })->when($request->media === 'without', function ($q) use ($mediaExpression) {
                    $q->whereRaw($mediaExpression . ' = ?', ['']);
                })
                ->when($request->visibility === 'visible', $visibleScope)
                ->when($request->visibility === 'hidden', function ($q) use ($hiddenIds) {
                    $q->where(function ($q) use ($hiddenIds) {
                        $q->whereIn('products.id', $hiddenIds)->orWhere(function ($q) {
                            $q->whereNotNull('products.is_active')->where('products.is_active','<>',1);
                        });
                    });
                })
                ->when($request->coverage === 'missing', function ($q) use ($coverageLinks) {
                    $q->addWhereExistsQuery((clone $coverageLinks)->selectRaw('1'), 'and', true);
                })->when($request->coverage === 'assigned', function ($q) use ($coverageLinks) {
                    $q->addWhereExistsQuery((clone $coverageLinks)->selectRaw('1'));
                })
                ->when($request->filled('category'), function ($q) use ($request) {
                    $q->where('category_id', $request->category);
                })->when($request->filled('q'), function ($q) use ($request) {
                    $term = '%'.addcslashes($request->q, '%_\\').'%';
                    $q->where(function ($query) use ($term) {
                        $query->where('name','like',$term)->orWhere('code','like',$term);
                    });
                })->orderByDesc('id')->paginate(40)->withQueryString();

            $assignedOptions = DB::table('taj_product_options as po')
                ->join('taj_catalog_options as o','o.id','=','po.option_id')
                ->whereIn('po.product_id',$products->getCollection()->pluck('id')->all())
                ->where('o.field','<>','collection')->orderBy('o.field')->orderBy('o.position')
                ->get(['po.product_id','o.field','o.ar','o.en'])->groupBy('product_id');
        }
        return response()->view('store.catalog-manager', compact('tab','fields','limits','categories','groups','counts','products',
            'assignedOptions','visibleTotal','visibleAssigned','hiddenIds'))
            ->header('X-Frame-Options','SAMEORIGIN')
            ->header('Content-Security-Policy',"frame-ancestors 'self'")
            ->header('Cache-Control','no-store, private');
    }


    public function image($id, $filename)
    {
        abort_unless(TajCatalog::manageable(),404);
        $path = DB::table('taj_catalog_options')->where('field','collection')->where('id',$id)->value('image_path');
        abort_unless($path && basename($path) === $filename && strpos($path,'taj-collections/') === 0 && Storage::disk('local')->exists($path),404);
        return Storage::disk('local')->response($path, null, ['X-Content-Type-Options'=>'nosniff']);
    }

    public function save(Request $request)
    {
        $this->access($request);
        TajCatalog::managerLocale($request);
        $request->validate(['action'=>'required|in:field,delete_field,option,delete_option,bulk','lang'=>'nullable|in:ar,en'], TajCatalog::validationMessages());
        $newFile = $oldFile = null;
        try {
            $message = DB::transaction(function () use ($request, &$newFile, &$oldFile) {
                if ($request->action === 'bulk') {
                    $this->authorize('update', Product::class);
                    return $this->bulk($request);
                }
                if (in_array($request->action,['field','delete_field'],true)) {
                    return $this->field($request);
                }
                return $this->option($request, $newFile, $oldFile);
            });
        } catch (\Throwable $exception) {
            if ($newFile) Storage::disk('local')->delete($newFile);
            throw $exception;
        }
        if ($oldFile && strpos($oldFile,'taj-collections/') === 0) {
            Storage::disk('local')->delete($oldFile);
        }
        return back()->with('catalog_saved',$message);
    }

    private function field(Request $r)
    {
        $fields = TajCatalog::fields();
        $r->validate(['field'=>['required','string',Rule::in(array_keys($fields))]], TajCatalog::validationMessages());
        $key = $r->field;
        abort_if($key === 'collection',422);
        $options = DB::table('taj_catalog_options')->where('field',$key)->lockForUpdate()->pluck('id');
        if ($r->action === 'delete_field') {
            if (isset(config('taj_catalog.fields')[$key]) || $options->isNotEmpty()) {
                $this->reject(__('taj_catalog.field_delete_restricted'));
            }
            DB::table('taj_catalog_fields')->where('field',$key)->delete();
            return __('taj_catalog.field_deleted');
        }
        $r->validate(['ar'=>'required|string|max:80','en'=>'required|string|max:80',
            'categories'=>'nullable|array','categories.*'=>['integer','distinct',Rule::exists('categories','id')->whereNull('deleted_at')]], TajCatalog::validationMessages());
        foreach ($fields as $other=>$labels) {
            if ($other !== $key && ($labels[0] === $r->ar || strcasecmp($labels[1],$r->en) === 0)) {
                $this->reject(__('taj_catalog.field_duplicate'));
            }
        }
        $ids = array_map('intval',$r->input('categories') ?? []);
        if ($ids && DB::table('taj_product_options as p')->join('products as t','t.id','=','p.product_id')
            ->whereIn('p.option_id',$options)->whereNull('t.deleted_at')
            ->where(function ($q) use ($ids) { $q->whereNotIn('t.category_id',$ids)->orWhereNull('t.category_id'); })->exists()) {
            $this->reject(__('taj_catalog.field_category_conflict'));
        }
        DB::table('taj_catalog_fields')->updateOrInsert(['field'=>$key],
            ['ar'=>$r->ar,'en'=>$r->en,'category_ids'=>$ids ? json_encode($ids) : null]);
        return __('taj_catalog.field_saved');
    }

    private function option(Request $r, &$newFile, &$oldFile)
    {
        $r->validate(['id'=>'required|integer'], TajCatalog::validationMessages());
        $item = DB::table('taj_catalog_options')->where('id',$r->id)->lockForUpdate()->first();
        abort_unless($item,404);
        if ($r->action === 'delete_option') {
            if (TajCatalog::automatic($item) || DB::table('taj_product_options')->where('option_id',$item->id)->exists()) {
                $this->reject(__('taj_catalog.option_delete_restricted'));
            }
            $oldFile = $item->image_path;
            DB::table('taj_catalog_options')->where('id',$item->id)->delete();
            return __('taj_catalog.deleted');
        }
        $data = $r->validate(['ar'=>'required|string|max:100','en'=>'required|string|max:100',
            'position'=>'required|integer|min:0|max:9999',
            'image'=>'nullable|image|mimes:jpeg,png,webp|max:2048|dimensions:max_width=4096,max_height=4096'], TajCatalog::validationMessages());
        unset($data['image']);
        if (DB::table('taj_catalog_options')->where('field',$item->field)->where('id','<>',$item->id)
            ->where(function ($q) use ($r) { $q->where('ar',$r->ar)->orWhere('en',$r->en); })->exists()) {
            $this->reject(__('taj_catalog.option_duplicate'));
        }
        if ($item->field === 'collection' && ($r->hasFile('image') || $r->boolean('clear_image'))) {
            $oldFile = $item->image_path;
            if ($r->hasFile('image')) {
                $newFile = $r->file('image')->store('taj-collections','local');
                if (!$newFile) $this->reject(__('taj_catalog.image_failed'));
            }
            $data['image_path'] = $newFile;
        }
        DB::table('taj_catalog_options')->where('id',$item->id)->update($data);
        return __('taj_catalog.saved');
    }

    private function bulk(Request $r)
    {
        $r->validate(['products'=>'required|array|min:1|max:40','products.*'=>'integer|distinct|min:1',
            'options'=>'required|array|min:1|max:100','options.*'=>'integer|distinct|min:1','mode'=>'required|in:add,remove'], TajCatalog::validationMessages());
        $ids = array_map('intval',$r->products);
        $selected = array_map('intval',$r->options);
        $products = DB::table('products')->whereNull('deleted_at')->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get(['id','category_id']);
        $items = DB::table('taj_catalog_options')->whereIn('id',$selected)->orderBy('id')->lockForUpdate()->get();
        if ($products->count()!==count($ids) || $items->count()!==count($selected)) {
            $this->reject(__('taj_catalog.data_changed'));
        }
        $limits = TajCatalog::constraints();
        foreach ($items as $item) {
            if (TajCatalog::automatic($item)) $this->reject(__('taj_catalog.automatic_no_manual'));
        }
        $links = DB::table('taj_product_options')->whereIn('product_id',$ids);
        if ($r->mode === 'remove') {
            $n = $links->whereIn('option_id',$selected)->delete();
            return __('taj_catalog.removed',['count'=>$n]);
        }
        $existing = $links->get()->groupBy('product_id');
        $insert = [];
        foreach ($products as $product) {
            $current = $existing->get($product->id,collect())->pluck('option_id')->all();
            if (count(array_unique(array_merge($current,$selected)))>100) $this->reject(__('taj_catalog.max_options'));
            foreach ($items as $item) {
                TajCatalog::checkCategory($limits,$item->field,$product->category_id);
                if (!in_array($item->id,$current)) $insert[] = ['product_id'=>$product->id,'option_id'=>$item->id];
            }
        }
        foreach (array_chunk($insert,400) as $chunk) DB::table('taj_product_options')->insert($chunk);
        return __('taj_catalog.added',['count'=>count($insert)]);
    }
}
