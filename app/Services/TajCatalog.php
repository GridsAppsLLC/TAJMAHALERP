<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class TajCatalog
{
    public static function ready()
    {
        return config('taj_catalog.enabled') && Schema::hasTable('taj_catalog_options')
            && Schema::hasTable('taj_product_options');
    }


    public static function language($value, $fallback = 'en')
    {
        return in_array($value, ['ar','en'], true) ? $value : ($fallback === 'ar' ? 'ar' : 'en');
    }

    public static function managerLocale($request)
    {
        app()->setLocale(self::language($request->input('lang'), 'ar'));
    }

    public static function validationMessages()
    {
        return __('taj_catalog.validation');
    }

    private const RULES = [
        'New arrivals', 'Best sellers', 'Trending', 'Last piece',
        'Back in stock', 'Under 50 ILS', 'Under 100 ILS',
    ];

    public static function automatic($option)
    {
        $rule = property_exists($option, 'rule_key') ? $option->rule_key : $option->en;
        return $option->field === 'collection' && in_array($rule, self::RULES, true);
    }

    public static function manageable()
    {
        return self::ready() && Schema::hasColumn('taj_catalog_fields', 'category_ids')
            && Schema::hasColumn('taj_catalog_options', 'rule_key');
    }

    public static function constraints()
    {
        if (!self::manageable()) {
            return [];
        }
        return DB::table('taj_catalog_fields')->whereNotNull('category_ids')
            ->pluck('category_ids', 'field')->map(function ($ids) {
                return array_map('intval', json_decode($ids, true, 512, JSON_THROW_ON_ERROR));
            })->all();
    }

    public static function fields()
    {
        $labels = config('taj_catalog.fields');
        if (Schema::hasTable('taj_catalog_fields')) {
            foreach (DB::table('taj_catalog_fields')->get() as $custom) {
                $labels[$custom->field] = [$custom->ar, $custom->en];
            }
        }
        return $labels;
    }

    public static function form($id = null, $store = false)
    {
        if (!self::ready()) {
            return null;
        }
        $groups = [];
        $fields = self::fields();
        $limits = self::constraints();
        $source = DB::table('taj_catalog_options');
        if (self::manageable()) {
            $source->orderBy('position');
        }
        foreach ($source->orderBy('id')->get()->groupBy('field') as $key => $items) {
            foreach ($items as $item) {
                $item->image = !empty($item->image_path) ? url('/catalog-images/'.$item->id.'/'.basename($item->image_path)) : null;
                unset($item->image_path);
            }
            if (!$store && $key === 'collection') {
                $items = $items->reject(function ($item) { return self::automatic($item); })->values();
            }
            $labels = $fields[$key] ?? null;
            if ($labels) {
                $groups[] = ['key' => $key, 'categories' => $limits[$key] ?? [], 'ar' => $labels[0], 'en' => $labels[1], 'items' => $items];
            }
        }
        return ['groups' => $groups, 'selected' => $id
            ? DB::table('taj_product_options')->where('product_id', $id)->pluck('option_id')->map(function ($v) { return (int) $v; })->values()->all()
            : []];
    }

    private static function options($ids, $locale = null)
    {
        if (!is_array($ids) || count($ids) > 100) {
            throw ValidationException::withMessages(['catalog_options' => __('taj_catalog.invalid_selection', [], $locale)]);
        }
        foreach ($ids as $id) {
            if (!is_int($id) || $id < 1) {
                throw ValidationException::withMessages(['catalog_options' => __('taj_catalog.invalid_option', [], $locale)]);
            }
        }
        $rows = DB::table('taj_catalog_options')->whereIn('id', $ids)->get();
        if ($rows->count() !== count($ids)) {
            throw ValidationException::withMessages(['catalog_options' => __('taj_catalog.unknown_option', [], $locale)]);
        }
        return $rows;
    }

    public static function checkCategory($limits, $field, $category, $locale = null)
    {
        if (!empty($limits[$field]) && !in_array((int) $category, $limits[$field], true)) {
            throw ValidationException::withMessages(['catalog_options' => __('taj_catalog.category_not_available', [], $locale)]);
        }
    }

    // Validate metadata before handling product images or warehouse mutations.
    // Null means preserve assignments; an empty array means clear them explicitly.
    public static function selectionFor($request, $productId, $category)
    {
        if (!self::ready()) {
            return null;
        }
        $locale = self::language($request->input('catalog_locale'), app()->getLocale());
        $limits = self::constraints();
        if (!$request->has('catalog_options')) {
            if ($productId && $limits) {
                $current = DB::table('taj_product_options as p')->join('taj_catalog_options as o', 'o.id', '=', 'p.option_id')
                    ->where('p.product_id', $productId)->pluck('o.field');
                foreach ($current as $key) {
                    self::checkCategory($limits, $key, $category, $locale);
                }
            }
            return null;
        }
        $raw = $request->input('catalog_options');
        $ids = is_string($raw) ? json_decode($raw) : $raw;
        foreach (self::options($ids, $locale) as $item) {
            self::checkCategory($limits, $item->field, $category, $locale);
            if (self::automatic($item)) {
                throw ValidationException::withMessages(['catalog_options' => __('taj_catalog.automatic_assign', [], $locale)]);
            }
        }
        return $ids;
    }

    // Use only with a selection validated in the same product transaction.
    public static function applySelection($productId, $ids)
    {
        if ($ids === null) {
            return;
        }
        DB::table('taj_product_options')->where('product_id', $productId)->delete();
        if ($ids) {
            DB::table('taj_product_options')->insert(array_map(function ($option) use ($productId) {
                return ['product_id' => $productId, 'option_id' => $option];
            }, $ids));
        }
    }

    public static function save($request, $productId, $category = null)
    {
        if (!self::ready()) {
            return;
        }
        $category = $category ?? (int) DB::table('products')->where('id', $productId)->value('category_id');
        self::applySelection($productId, self::selectionFor($request, $productId, $category));
    }


    public static function filter($query, $raw)
    {
        if (!self::ready()) {
            return;
        }
        if (!is_string($raw) || !preg_match('/^\d{1,9}(,\d{1,9}){0,99}$/D', $raw)) {
            throw ValidationException::withMessages(['catalog_options' => __('taj_catalog.invalid_filter')]);
        }
        foreach (self::options(array_map('intval', explode(',', $raw)))->groupBy('field') as $options) {
            $query->where(function ($group) use ($options) {
                $manual = $options->reject(function ($item) { return self::automatic($item); });
                if ($manual->isNotEmpty()) {
                    $group->whereExists(function ($q) use ($manual) {
                        $q->selectRaw('1')->from('taj_product_options')
                            ->whereColumn('taj_product_options.product_id', 'products.id')
                            ->whereIn('option_id', $manual->pluck('id'));
                    });
                }
                foreach ($options as $item) {
                    if (self::automatic($item)) {
                        $group->orWhere(function ($q) use ($item) {
                            self::applyRule($q, $item->rule_key ?? $item->en);
                        });
                    }
                }
            });
        }
    }

    private static function applyRule($q, $rule)
    {
        if ($rule === 'New arrivals') {
            $q->whereBetween('products.created_at', [now()->subDays(30), now()]);
        } elseif ($rule === 'Under 50 ILS' || $rule === 'Under 100 ILS') {
            // Match CatalogController::priceFor, including exclusive tax.
            $q->whereRaw('ROUND(ROUND(products.price,2) * (CASE WHEN products.tax_method = 1 AND products.TaxNet > 0 THEN 1 + products.TaxNet/100.0 ELSE 1 END),2) < ?', [$rule === 'Under 50 ILS' ? 50 : 100]);
        } elseif ($rule === 'Last piece' || $rule === 'Back in stock') {
            $stock = CatalogAvailability::forProduct();
            if ($rule === 'Last piece') {
                $q->where($stock, '=', 1);
            } else {
                $q->where($stock, '>', 0)->whereExists(function ($history) {
                    $history->selectRaw('1')->from('product_quantities')
                        ->whereColumn('product_id', 'products.id')->whereNull('deleted_at')
                        ->whereNull('product_variant_id')->where('qty', '<=', 0)
                        ->where('created_at', '>=', now()->subDays(14));
                });
            }
        } else {
            $popular = $rule === 'Trending';
            $top = DB::table('sale_details as d')->join('sales as s', 's.id', '=', 'd.sale_id')
                ->whereNull('s.deleted_at')->where('s.statut', 'completed')
                ->where('s.date', '>=', today()->subDays($popular ? 6 : 29))
                ->where('s.date', '<=', today())->where('d.quantity', '>', 0)
                ->groupBy('d.product_id')->orderByRaw($popular ? 'COUNT(DISTINCT s.id) DESC' : 'SUM(d.quantity) DESC')
                ->orderBy('d.product_id')->limit(20)->pluck('d.product_id');
            $q->whereIn('products.id', $top);
        }
    }
}
