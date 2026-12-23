<?php

namespace App\Http\Controllers;

use App\Exports\ProductsExport;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\product_upsale;
use App\Models\ProductVariant;
use App\Models\product_warehouse;
use App\Models\SubCategory;
use App\Models\SubSubCategory;
use App\Models\Unit;
use App\Models\Warehouse;
use App\utils\helpers;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use \Gumlet\ImageResize;

class ProductsController extends BaseController
{

    //------------ Get ALL Products --------------\\

    public function index(request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType == "none" ? 'desc' : $request->SortType;

        $helpers = new helpers();
        // Filter fields With Params to retrieve
        $columns = array(0 => 'name', 1 => 'category_id', 2 => 'brand_id', 3 => 'code');
        $param = array(0 => 'like', 1 => '=', 2 => '=', 3 => 'like');
        $data = array();

        $products = Product::select("*",
            \DB::raw('(SELECT SUM(qte) FROM product_warehouse WHERE product_warehouse.product_id  = products.id) as total_qty'))
            ->with('unit', 'category', 'sub_category', 'sub_sub_category', 'brand')
            ->where('deleted_at', '=', null);


        //Multiple Filter
        $Filtred = $helpers->filter($products, $columns, $param, $request)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('products.name', 'LIKE', "%{$request->search}%")
                        // Codes match only exactly, like the price check
                        ->orWhere('products.code', trim($request->search))
                        // A variant's sub barcode finds its product
                        ->orWhereIn('products.id', ProductVariant::where('code', trim($request->search))
                            ->whereNull('deleted_at')->select('product_id'))
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('category', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('brand', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $Filtred->count();
        $products = $Filtred->offset($offSet)
            ->limit($perPage);

        if ($order == "quantity")
            $products = $products->orderBy('total_qty', $dir)->get();
        else
            $products = $products->orderBy($order, $dir)->get();

        foreach ($products as $product) {
            $item['id'] = $product->id;
            $item['code'] = $product->code;
            $item['name'] = $product->name;
            $item['category'] = $product['category']->name;
            $item['sub_category'] = isset($product['sub_category']) ? $product['sub_category']->name : '';
            $item['sub_sub_category'] = isset($product['sub_sub_category']) ? $product['sub_sub_category']->name : '';
            $item['brand'] = $product['brand'] ? $product['brand']->name : 'N/D';
            $item['unit'] = $product['unit']->ShortName;
            $item['price'] = $product->price;
            $item['total_qty'] = $product->total_qty;

            $product_warehouse_data = product_warehouse::where('product_id', $product->id)
                ->where('deleted_at', '=', null)
                ->get();

            $total_qty = 0;
            foreach ($product_warehouse_data as $product_warehouse) {
                $total_qty += $product_warehouse->qte;
                $item['quantity'] = $total_qty;
            }

            $firstimage = explode(',', $product->image);
            $item['image'] = $firstimage[0];

            $data[] = $item;
        }

        $warehouses = Warehouse::where('deleted_at', null)->get(['id', 'name']);
        $categories = Category::where('deleted_at', null)->get(['id', 'name']);
        $brands = Brand::where('deleted_at', null)->get(['id', 'name']);


        return response()->json([
            'warehouses' => $warehouses,
            'categories' => $categories,
            'brands' => $brands,
            'products' => $data,
            'totalRows' => $totalRows,
        ]);
    }

    //-------------- Store new  Product  ---------------\\

    public function store(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'create', Product::class);

        try {
            $this->validate($request, [
                'code' => ['required', Rule::unique('products')->where(function ($query) {
                    return $query->where('deleted_at', '=', null);
                }), $this->notVariantCode()],
                'name' => ['required', Rule::unique('products')->where(function ($query) {
                    return $query->where('deleted_at', '=', null);
                })],
                'Type_barcode' => 'required',
                'price' => 'required',
                'category_id' => 'required',
                'sub_category_id' => 'required',
                'cost' => 'required',
                'unit_id' => 'required',
                'product_upsales' => 'array',
                'product_upsales.*.quantity' => 'distinct',
            ], [
                'code.unique' => 'هذا الباركود مستخدم مسبقاً',
                'name.unique' => 'هذا المنتج موجود مسبقاً',
                'product_upsales.array' => 'Product upsale must be an array',
                'product_upsales.*.quantity.distinct' => 'Product upsale  must be distinct quantity',

            ]);

            $variants_values_exist = collect($request->variants)->values()->toArray();

            $filteredVariantsCustom = collect($request->variants_custom)->filter(function ($item, $key) use ($variants_values_exist) {
                return collect($variants_values_exist)->contains($item['name']);
            });

            $selected_colors = array_values(array_filter(explode(',', (string) $request->select_colors)));


            \DB::transaction(function () use ($request, $filteredVariantsCustom, $selected_colors) {

                //-- Create New Product
                $Product = new Product;

                //-- Field Required
                $Product->name = $request['name'];
                $Product->code = $request['code'];
                $Product->Type_barcode = $request['Type_barcode'];
                $Product->price = $request['price'];
                $Product->category_id = $request['category_id'];
                $Product->sub_category_id = $request['sub_category_id'];
                $Product->sub_sub_category_id = $request['sub_sub_category_id'] ?? null;
                $Product->brand_id = $request['brand_id'];
                $Product->TaxNet = $request['TaxNet'] ? $request['TaxNet'] : 0;
                $Product->tax_method = $request['tax_method'];
                $Product->note = $request['note'];
                $Product->cost = $request['cost'];
                $Product->unit_id = $request['unit_id'];
                $Product->unit_sale_id = $request['unit_sale_id'];
                $Product->unit_purchase_id = $request['unit_purchase_id'];
                $Product->stock_alert = $request['stock_alert'] ? $request['stock_alert'] : 0;
                $Product->is_variant = $request['is_variant'] == 'true' ? 1 : 0;
                $Product->reward_points_enabled = filter_var($request->input('reward_points_enabled', true), FILTER_VALIDATE_BOOLEAN);
                $catalogSelection = \App\Services\TajCatalog::selectionFor($request, null, $Product->category_id);

                if ($request['images']) {
                    $files = $request['images'];
                    foreach ($files as $file) {
                        $fileData = ImageResize::createFromString(base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $file['path'])));
                        $fileData->resize(200, 200);
                        $name = rand(11111111, 99999999) . $file['name'];
                        $path = public_path() . '/images/products/';
                        $success = file_put_contents($path . $name, $fileData);
                        $images[] = $name;
                    }
                    $filename = implode(",", $images);
                } else {
                    $filename = 'no-image.png';
                }

                $Product->image = $filename;

                $Product->save();
                \App\Services\TajCatalog::applySelection($Product->id, $catalogSelection);

                //for up sale
                if ($request->product_upsales) {
                    foreach ($request->product_upsales as $upsale) {

                        $data[] = [
                            'product_id' => $Product->id,
                            'qty' => $upsale['quantity'],
                            'discount' => $upsale['discount'],
                            'discount_type' => 'fixed',

                        ];

                    }
                    product_upsale::insert($data);
                }
                //for end up sale


                // Store Variants Product
                if ($request['is_variant'] == 'true') {
                    $Product_variants_data = [];
                    $variant_codes = [];
                    foreach ($this->combineColorsAndSizes($selected_colors, (array) $request['variants']) as $variant) {
                        $variant_code = generateVariantCode($Product->id, $variant_codes);
                        $variant_codes[] = $variant_code;
                        $Product_variants_data[] = [
                            'product_id' => $Product->id,
                            'name' => $variant['name'],
                            'code' => $variant_code,
                            'color' => $variant['color'],
                        ];
                    }
                    if ($Product_variants_data) {
                        ProductVariant::insert($Product_variants_data);
                    } else {
                        $Product->update(['is_variant' => 0]);
                    }
                }

                //--Store Product Warehouse
                $warehouses = Warehouse::where('deleted_at', null)->pluck('id')->toArray();
                if ($warehouses) {
                    $Product_variants = ProductVariant::where('product_id', $Product->id)
                        ->where('deleted_at', null)
                        ->get();
                    foreach ($warehouses as $warehouse) {
                        if ($request['is_variant'] == 'true') {
                            foreach ($Product_variants as $product_variant) {

                                $product_warehouse[] = [
                                    'product_id' => $Product->id,
                                    'warehouse_id' => $warehouse,
                                    'product_variant_id' => $product_variant->id,
                                ];
                            }
                        } else {
                            $product_warehouse[] = [
                                'product_id' => $Product->id,
                                'warehouse_id' => $warehouse,
                            ];
                        }
                    }
                    product_warehouse::insert($product_warehouse);
                }

            }, 10);

            return response()->json(['success' => true]);

        } catch (ValidationException $e) {
            return response()->json([
                'status' => 422,
                'msg' => 'error',
                'errors' => $e->errors(),
            ], 422);
        }

    }

    //-------------- Update Product  ---------------\\
    //-----------------------------------------------\\

    public function update(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'update', Product::class);
        try {
            $this->validate($request, [
                'code' => ['required', Rule::unique('products')->ignore($id)->where(function ($query) {
                    return $query->where('deleted_at', '=', null);
                }), $this->notVariantCode()],
                'name' => ['required', Rule::unique('products')->ignore($id)->where(function ($query) {
                    return $query->where('deleted_at', '=', null);
                })],
                'Type_barcode' => 'required',
                'price' => 'required',
                'category_id' => 'required',
                'sub_category_id' => 'required',
                'cost' => 'required',
                'unit_id' => 'required',
                'product_upsales' => 'array',
                'product_upsales.*.quantity' => 'distinct',
            ], [
                'code.unique' => 'هذا الباركود مستخدم مسبقاً',
                'name.unique' => 'هذا المنتج موجود مسبقاً',
                'code.required' => 'This field is required',
                'product_upsales.array' => 'Product upsale must be an array',
                'product_upsales.*.quantity.distinct' => 'Product upsale  must be distinct quantity',

            ]);

            // Sub barcodes of the variants must be unique
            $variantCodes = [];
            foreach ((array) $request['variants'] as $variant) {
                if (empty($variant['code']) || $variant['code'] === 'null') {
                    continue;
                }
                $variantCode = trim($variant['code']);
                $usedByVariant = ProductVariant::where('code', $variantCode)
                    ->whereNull('deleted_at')
                    ->when(isset($variant['id']), function ($q) use ($variant) {
                        $q->where('id', '!=', $variant['id']);
                    })
                    ->exists();
                $usedByProduct = Product::where('code', $variantCode)->whereNull('deleted_at')->exists();
                if (in_array($variantCode, $variantCodes, true) || $usedByVariant || $usedByProduct) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'variant_code' => ['Sub barcode ' . $variantCode . ' already used'],
                    ]);
                }
                $variantCodes[] = $variantCode;
            }

            $stockMoved = false;
            \DB::transaction(function () use ($request, $id, &$stockMoved) {

                $Product = Product::where('id', $id)
                    ->where('deleted_at', '=', null)
                    ->first();

                //-- Update Product
                $Product->name = $request['name'];
                $Product->code = $request['code'];
                $Product->Type_barcode = $request['Type_barcode'];
                $Product->price = $request['price'];
                $Product->category_id = $request['category_id'];
                $Product->brand_id = $request['brand_id'] == 'null' ? Null : $request['brand_id'];
                $Product->TaxNet = $request['TaxNet'];
                $Product->tax_method = $request['tax_method'];
                $Product->note = $request['note'];
                $Product->cost = $request['cost'];
                $Product->unit_id = $request['unit_id'];
                $Product->unit_sale_id = $request['unit_sale_id'] ? $request['unit_sale_id'] : $request['unit_id'];
                $Product->unit_purchase_id = $request['unit_purchase_id'] ? $request['unit_purchase_id'] : $request['unit_id'];
                $Product->stock_alert = $request['stock_alert'];
                $Product->is_variant = $request['is_variant'] == 'true' ? 1 : 0;
                $Product->reward_points_enabled = filter_var($request->input('reward_points_enabled', true), FILTER_VALIDATE_BOOLEAN);
                \App\Services\TajCatalog::save($request, $Product->id, $Product->category_id);

                // Store Variants Product
                $oldVariants = ProductVariant::where('product_id', $id)
                    ->where('deleted_at', null)
                    ->get();

                $warehouses = Warehouse::where('deleted_at', null)
                    ->pluck('id')
                    ->toArray();


                //for up sale
                product_upsale::where('product_id', $Product->id)->delete();
                if ($request->product_upsales) {
                    foreach ($request->product_upsales as $upsale) {

                        $data[] = [
                            'product_id' => $Product->id,
                            'qty' => $upsale['quantity'],
                            'discount' => $upsale['discount'],
                            'discount_type' => 'fixed',

                        ];

                    }
                    product_upsale::insert($data);
                }
                //for end up sale

                // Keep existing variants (with id) and expand new ones with the selected colors
                $selected_colors = array_values(array_filter(explode(',', (string) $request->select_colors)));
                $existingVariants = [];
                $newSizes = [];
                foreach ((array) $request['variants'] as $variant) {
                    if (isset($variant['id'])) {
                        $existingVariants[] = $variant;
                    } elseif (!empty($variant['text'])) {
                        $newSizes[] = $variant['text'];
                    }
                }
                $newVariants = [];
                foreach ($this->combineColorsAndSizes($selected_colors, $newSizes) as $variant) {
                    $newVariants[] = ['text' => $variant['name'], 'color' => $variant['color']];
                }
                $requestVariants = array_merge($existingVariants, $newVariants);

                if ($request['is_variant'] == 'true' && empty($requestVariants)) {
                    $Product->is_variant = 0;
                }

                if ($Product->is_variant) {

                    if ($oldVariants->isNotEmpty()) {
                        $new_variants_id = [];
                        $var = 'id';

                        foreach ($requestVariants as $new_id) {
                            if (array_key_exists($var, $new_id)) {
                                $new_variants_id[] = $new_id['id'];
                            } else {
                                $new_variants_id[] = 0;
                            }
                        }

                        foreach ($oldVariants as $key => $value) {
                            $old_variants_id[] = $value->id;

                            // Delete Variant
                            if (!in_array($old_variants_id[$key], $new_variants_id)) {
                                // Its stock would be dropped without any record, so it has to be zeroed first
                                $variantQty = getCurrentProductQTY($id, $value->id);
                                if (abs($variantQty) > 0.0001) {
                                    throw ValidationException::withMessages([
                                        'variant_stock' => ['لا يمكن حذف المتغير ' . $value->name . ' وعليه كمية (' . round($variantQty, 4) . '). صفّر كميته أولاً بالتسوية.'],
                                    ]);
                                }
                                $this->assertNoReservedStock($id, [$value->id], 'لا يمكن حذف المتغير ' . $value->name . ' وعليه كمية محجوزة. ألغِ الحجز أو أكمله أولاً.');

                                $ProductVariant = ProductVariant::findOrFail($value->id);
                                $ProductVariant->deleted_at = Carbon::now();
                                $ProductVariant->save();

                                $ProductWarehouse = product_warehouse::where('product_variant_id', $value->id)
                                    ->update(['deleted_at' => Carbon::now()]);
                            }
                        }

                        foreach ($requestVariants as $key => $variant) {
                            if (array_key_exists($var, $variant)) {

                                $ProductVariantDT = new ProductVariant;

                                //-- Field Required
                                $ProductVariantDT->product_id = $variant['product_id'];
                                $ProductVariantDT->name = $variant['text'];
                                $ProductVariantDT->qty = $variant['qty'];
                                $ProductVariantUP['product_id'] = $variant['product_id'];
                                $ProductVariantUP['name'] = $variant['text'];
                                $ProductVariantUP['qty'] = $variant['qty'];
                                $ProductVariantUP['code'] = !empty($variant['code']) && $variant['code'] !== 'null'
                                    ? $variant['code']
                                    : (ProductVariant::where('id', $variant['id'])->value('code') ?: generateVariantCode($id));

                            } else {
                                $ProductVariantDT = new ProductVariant;

                                //-- Field Required
                                $ProductVariantDT->product_id = $id;
                                $ProductVariantDT->name = $variant['text'];
                                $ProductVariantDT->color = $variant['color'] ?? null;
                                $ProductVariantDT->code = generateVariantCode($id);
                                $ProductVariantDT->qty = 0.00;
                                $ProductVariantUP['product_id'] = $id;
                                $ProductVariantUP['name'] = $variant['text'];
                                $ProductVariantUP['qty'] = 0.00;
                            }

                            if (!in_array($new_variants_id[$key], $old_variants_id)) {
                                $ProductVariantDT->save();

                                //--Store Product warehouse
                                if ($warehouses) {
                                    $product_warehouse = [];
                                    foreach ($warehouses as $warehouse) {

                                        $product_warehouse[] = [
                                            'product_id' => $id,
                                            'warehouse_id' => $warehouse,
                                            'product_variant_id' => $ProductVariantDT->id,
                                        ];

                                    }
                                    product_warehouse::insert($product_warehouse);
                                }
                            } else {
                                ProductVariant::where('id', $variant['id'])->update($ProductVariantUP);
                            }
                        }

                    } else {
                        // The stock the product had without variants is moved into the new variants, never dropped
                        $variantStock = $this->distributeStockToVariants($request, $id, $requestVariants);

                        $ProducttWarehouse = product_warehouse::where('product_id', $id)
                            ->update([
                                'deleted_at' => Carbon::now(),
                            ]);

                        foreach ($requestVariants as $variant) {
                            $product_warehouse_DT = [];
                            $ProductVarDT = new ProductVariant;

                            //-- Field Required
                            $ProductVarDT->product_id = $id;
                            $ProductVarDT->name = $variant['text'];
                            $ProductVarDT->color = $variant['color'] ?? null;
                            $ProductVarDT->code = generateVariantCode($id);
                            $ProductVarDT->save();

                            //-- Store Product warehouse
                            if ($warehouses) {
                                foreach ($warehouses as $warehouse) {

                                    $product_warehouse_DT[] = [
                                        'product_id' => $id,
                                        'warehouse_id' => $warehouse,
                                        'product_variant_id' => $ProductVarDT->id,
                                        'qte' => $variantStock[$variant['text']][$warehouse] ?? 0,
                                    ];
                                }

                                product_warehouse::insert($product_warehouse_DT);
                            }
                        }

                        $stockMoved = !empty($variantStock);
                    }
                } else {
                    if ($oldVariants->isNotEmpty()) {
                        // The variants' stock is summed back into the product without variants
                        $variantsStock = product_warehouse::where('product_id', $id)
                            ->whereNull('deleted_at')
                            ->whereIn('product_variant_id', $oldVariants->pluck('id'))
                            ->groupBy('warehouse_id')
                            ->selectRaw('warehouse_id, SUM(qte) as qte')
                            ->pluck('qte', 'warehouse_id');
                        $this->assertNoReservedStock($id, $oldVariants->pluck('id')->all());

                        foreach ($oldVariants as $old_var) {
                            $var_old = ProductVariant::where('product_id', $old_var['product_id'])
                                ->where('deleted_at', null)
                                ->first();
                            $var_old->deleted_at = Carbon::now();
                            $var_old->save();

                            $ProducttWarehouse = product_warehouse::where('product_variant_id', $old_var['id'])
                                ->update([
                                    'deleted_at' => Carbon::now(),
                                ]);
                        }

                        if ($warehouses) {
                            foreach ($warehouses as $warehouse) {

                                $product_warehouse[] = [
                                    'product_id' => $id,
                                    'warehouse_id' => $warehouse,
                                    'product_variant_id' => null,
                                    'qte' => $variantsStock[$warehouse] ?? 0,
                                ];

                            }
                            product_warehouse::insert($product_warehouse);
                        }

                        $stockMoved = $variantsStock->filter()->isNotEmpty();
                    }
                }

                if ($request['images'] === null) {

                    if ($Product->image !== null) {
                        foreach (explode(',', $Product->image) as $img) {
                            $pathIMG = public_path() . '/images/products/' . $img;
                            if (file_exists($pathIMG)) {
                                if ($img != 'no-image.png') {
                                    @unlink($pathIMG);
                                }
                            }
                        }
                    }
                    $filename = 'no-image.png';
                } else {
                    if ($Product->image !== null) {
                        foreach (explode(',', $Product->image) as $img) {
                            $pathIMG = public_path() . '/images/products/' . $img;
                            if (file_exists($pathIMG)) {
                                if ($img != 'no-image.png') {
                                    @unlink($pathIMG);
                                }
                            }
                        }
                    }
                    $files = $request['images'];
                    foreach ($files as $file) {
                        $fileData = ImageResize::createFromString(base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $file['path'])));
                        $fileData->resize(200, 200);
                        $name = rand(11111111, 99999999) . $file['name'];
                        $path = public_path() . '/images/products/';
                        $success = file_put_contents($path . $name, $fileData);
                        $images[] = $name;
                    }
                    $filename = implode(",", $images);
                }

                $Product->image = $filename;
                $Product->save();


            }, 10);

            // Stock moved between the product and its variants: record it in the quantity and cost history
            if ($stockMoved) {
                addProductQuantityHelper($id);
            }

            return response()->json(['success' => true]);

        } catch (ValidationException $e) {
            return response()->json([
                'status' => 422,
                'msg' => 'error',
                'errors' => $e->errors(),
            ], 422);
        }

    }

    //-------------- Remove Product  ---------------\\
    //-----------------------------------------------\\

    public function destroy(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'delete', Product::class);

        \DB::transaction(function () use ($id) {

            $Product = Product::findOrFail($id);
            $Product->deleted_at = Carbon::now();
            $Product->save();

            foreach (explode(',', $Product->image) as $img) {
                $pathIMG = public_path() . '/images/products/' . $img;
                if (file_exists($pathIMG)) {
                    if ($img != 'no-image.png') {
                        @unlink($pathIMG);
                    }
                }
            }

            product_warehouse::where('product_id', $id)->update([
                'deleted_at' => Carbon::now(),
            ]);

            ProductVariant::where('product_id', $id)->update([
                'deleted_at' => Carbon::now(),
            ]);

        }, 10);

        return response()->json(['success' => true]);

    }

    //-------------- Delete by selection  ---------------\\

    public function delete_by_selection(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'delete', Product::class);

        \DB::transaction(function () use ($request) {
            $selectedIds = $request->selectedIds;
            foreach ($selectedIds as $product_id) {

                $Product = Product::findOrFail($product_id);
                $Product->deleted_at = Carbon::now();
                $Product->save();

                foreach (explode(',', $Product->image) as $img) {
                    $pathIMG = public_path() . '/images/products/' . $img;
                    if (file_exists($pathIMG)) {
                        if ($img != 'no-image.png') {
                            @unlink($pathIMG);
                        }
                    }
                }

                product_warehouse::where('product_id', $product_id)->update([
                    'deleted_at' => Carbon::now(),
                ]);

                ProductVariant::where('product_id', $product_id)->update([
                    'deleted_at' => Carbon::now(),
                ]);
            }

        }, 10);

        return response()->json(['success' => true]);

    }

    //-------------- Export All Product to EXCEL  ---------------\\

    public function export_Excel(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', Product::class);

        return Excel::download(new ProductsExport, 'List_Products.xlsx');
    }

    //--------------  Show Product Details ---------------\\

    public function Get_Products_Details(Request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'view', Product::class);

        $Product = Product::where('deleted_at', '=', null)->findOrFail($id);
        $warehouses = Warehouse::where('deleted_at', '=', null)->get();

        $item['id'] = $Product->id;
        $item['code'] = $Product->code;
        $item['Type_barcode'] = $Product->Type_barcode;
        $item['name'] = $Product->name;
        $item['category'] = $Product['category']->name;
        $item['brand'] = $Product['brand'] ? $Product['brand']->name : 'N/D';
        $item['unit'] = $Product['unit']->ShortName;
        $item['price'] = $Product->price;
        $item['cost'] = $Product->cost;
        $item['stock_alert'] = $Product->stock_alert;
        $item['taxe'] = $Product->TaxNet;
        $item['tax_method'] = $Product->tax_method = 1 ? 'Exclusive' : 'Inclusive';

        if ($Product->is_variant) {
            $item['is_variant'] = 'yes';
            $productsVariants = ProductVariant::where('product_id', $id)
                ->where('deleted_at', null)
                ->get();
            foreach ($productsVariants as $variant) {
                $item['ProductVariant'][] = $variant->code ? $variant->name . ' (' . $variant->code . ')' : $variant->name;

                foreach ($warehouses as $warehouse) {
                    $product_warehouse = DB::table('product_warehouse')
                        ->where('product_id', $id)
                        ->where('deleted_at', '=', null)
                        ->where('warehouse_id', $warehouse->id)
                        ->where('product_variant_id', $variant->id)
                        ->select(DB::raw('SUM(product_warehouse.qte) AS sum'))
                        ->first();

                    $war_var['mag'] = $warehouse->name;
                    $war_var['variant'] = $variant->name;
                    $war_var['qte'] = $product_warehouse->sum;
                    $item['CountQTY_variants'][] = $war_var;
                }

            }
        } else {
            $item['is_variant'] = 'no';
            $item['CountQTY_variants'] = [];
        }

        foreach ($warehouses as $warehouse) {
            $product_warehouse_data = DB::table('product_warehouse')
                ->where('deleted_at', '=', null)
                ->where('product_id', $id)
                ->where('warehouse_id', $warehouse->id)
                ->select(DB::raw('SUM(product_warehouse.qte) AS sum'))
                ->first();

            $war['mag'] = $warehouse->name;
            $war['qte'] = $product_warehouse_data->sum;
            $item['CountQTY'][] = $war;
        }

        if ($Product->image != '') {
            foreach (explode(',', $Product->image) as $img) {
                $item['images'][] = $img;
            }
        }

        /*start for test*/
        $item['old_qty'] = (int)getOldQty($Product->id, $request->date_from, $request->date_to);
        $item['in_qty'] = getProductQty('purchase_details',$Product->id, $request->date_from, $request->date_to);
        $item['out_qty'] = getProductQty('sale_details', $Product->id, $request->date_from, $request->date_to);
        $item['end_qty'] = $item['old_qty'] + $item['in_qty'] - $item['out_qty'];
        $item['CountQTY'][0]['qte']=$item['end_qty'];
        /*end for test*/

        $data[] = $item;


        return response()->json($data[0]);

    }

    //------------ Get products By Warehouse -----------------\\

    public function Products_by_Warehouse(request $request, $id)
    {
        $data = [];
        $posAvailable = $request->boolean('pos_available');
        $reserved = [];
        if ($posAvailable) {
            $this->authorizeForUser($request->user('api'), 'Sales_pos', \App\Models\Sale::class);
            $reserved = app(\App\Services\ReservationsService::class)->reservedBaseQuantitiesForWarehouse($id);
        }
        $product_warehouse_data = product_warehouse::with('warehouse', 'product', 'productVariant')
            ->where('warehouse_id', $id)
            ->where('deleted_at', '=', null)
            ->where(function ($query) use ($request) {
                if ($request->stock == '1') {
                    return $query->where('qte', '>', 0);
                }
            })->get();

        foreach ($product_warehouse_data as $product_warehouse) {

            if ($product_warehouse->product_variant_id) {
                $item['product_variant_id'] = $product_warehouse->product_variant_id;
                $item['code'] = variantCode($product_warehouse['productVariant'], $product_warehouse['product']->code);
                $item['Variant'] = $product_warehouse['productVariant']->name;
                $item['Variant_Color'] = $product_warehouse['productVariant']->color;
                $parts = splitVariantColorSize($product_warehouse['productVariant']->name, $product_warehouse['productVariant']->color);
                $item['Variant_Color_Name'] = $parts['color'];
                $item['Variant_Size'] = $parts['size'];
            } else {
                $item['product_variant_id'] = null;
                $item['Variant'] = null;
                $item['Variant_Color'] = null;
                $item['Variant_Color_Name'] = null;
                $item['Variant_Size'] = null;
                $item['code'] = $product_warehouse['product']->code;
            }

            $item['id'] = $product_warehouse->product_id;
            $item['name'] = $product_warehouse['product']->name;
            $item['barcode'] = $product_warehouse['product']->code;
            $item['Type_barcode'] = $product_warehouse['product']->Type_barcode;
            $firstimage = explode(',', $product_warehouse['product']->image);
            $item['image'] = $firstimage[0];

            $saleStock = (float) $product_warehouse->qte;
            if ($posAvailable) {
                $key = $product_warehouse->product_id . ':' . ($product_warehouse->product_variant_id ?: '');
                $saleStock = max(0, $saleStock - ($reserved[$key] ?? 0));
                $item['qte_available'] = $saleStock;
                if ($request->stock == '1' && $saleStock <= 0) {
                    continue;
                }
            }
            if ($product_warehouse['product']['unitSale']->operator == '/') {
                $item['qte_sale'] = $saleStock * $product_warehouse['product']['unitSale']->operator_value;
                $price = $product_warehouse['product']->price / $product_warehouse['product']['unitSale']->operator_value;
            } else {
                $item['qte_sale'] = $saleStock / $product_warehouse['product']['unitSale']->operator_value;
                $price = $product_warehouse['product']->price * $product_warehouse['product']['unitSale']->operator_value;
            }

            if ($product_warehouse['product']['unitPurchase']->operator == '/') {
                $item['qte_purchase'] = round($product_warehouse->qte * $product_warehouse['product']['unitPurchase']->operator_value, 5);
            } else {
                $item['qte_purchase'] = round($product_warehouse->qte / $product_warehouse['product']['unitPurchase']->operator_value, 5);
            }

            $item['qte'] = $product_warehouse->qte;
            $item['unitSale'] = $product_warehouse['product']['unitSale']->ShortName;
            $item['unitPurchase'] = $product_warehouse['product']['unitPurchase']->ShortName;

            if ($product_warehouse['product']->TaxNet !== 0.0) {
                //Exclusive
                if ($product_warehouse['product']->tax_method == '1') {
                    $tax_price = $price * $product_warehouse['product']->TaxNet / 100;
                    $item['Net_price'] = $price + $tax_price;
                    // Inxclusive
                } else {
                    $item['Net_price'] = $price;
                }
            } else {
                $item['Net_price'] = $price;
            }

            $data[] = $item;
        }

        return response()->json($data);
    }

    //------------ Get product By ID -----------------\\

    public function show($id)
    {

        $Product_data = Product::with(['unit','upsales'])
            ->where('id', $id)
            ->where('deleted_at', '=', null)
            ->first();

        $data = [];
        $item['id'] = $Product_data['id'];
        $item['name'] = $Product_data['name'];
        $item['Type_barcode'] = $Product_data['Type_barcode'];
        $item['unit_id'] = $Product_data['unit']->id;
        $item['unit'] = $Product_data['unit']->ShortName;
        $item['purchase_unit_id'] = $Product_data['unitPurchase']->id;
        $item['unitPurchase'] = $Product_data['unitPurchase']->ShortName;
        $item['sale_unit_id'] = $Product_data['unitSale']->id;
        $item['unitSale'] = $Product_data['unitSale']->ShortName;
        $item['upsales'] = $Product_data['upsales'];
        $item['tax_method'] = $Product_data['tax_method'];
        $item['tax_percent'] = $Product_data['TaxNet'];

        if ($Product_data['unitSale']->operator == '/') {
            $price = $Product_data['price'] / $Product_data['unitSale']->operator_value;

        } else {
            $price = $Product_data['price'] * $Product_data['unitSale']->operator_value;
        }

        if ($Product_data['unitPurchase']->operator == '/') {
            $cost = $Product_data['cost'] / $Product_data['unitPurchase']->operator_value;
        } else {
            $cost = $Product_data['cost'] * $Product_data['unitPurchase']->operator_value;
        }

        $item['Unit_cost'] = $cost;
        $item['fix_cost'] = $Product_data['cost'];
        $item['Unit_price'] = $price;
        $item['fix_price'] = $Product_data['price'];

        if ($Product_data->TaxNet !== 0.0) {
            //Exclusive
            if ($Product_data['tax_method'] == '1') {
                $tax_price = $price * $Product_data['TaxNet'] / 100;
                $tax_cost = $cost * $Product_data['TaxNet'] / 100;

                $item['Total_cost'] = $cost + $tax_cost;
                $item['Total_price'] = $price + $tax_price;
                $item['Net_cost'] = $cost;
                $item['Net_price'] = $price;
                $item['tax_price'] = $tax_price;
                $item['tax_cost'] = $tax_cost;

                // Inxclusive
            } else {
                $item['Total_cost'] = $cost;
                $item['Total_price'] = $price;
                $item['Net_cost'] = $cost / (($Product_data['TaxNet'] / 100) + 1);
                $item['Net_price'] = $price / (($Product_data['TaxNet'] / 100) + 1);
                $item['tax_cost'] = $item['Total_cost'] - $item['Net_cost'];
                $item['tax_price'] = $item['Total_price'] - $item['Net_price'];
            }
        } else {
            $item['Total_cost'] = $cost;
            $item['Total_price'] = $price;
            $item['Net_cost'] = $cost;
            $item['Net_price'] = $price;
            $item['tax_price'] = 0;
            $item['tax_cost'] = 0;
        }

        $data[] = $item;

        return response()->json($data[0]);
    }

    //--------------  Product Quantity Alerts ---------------\\

    public function Products_Alert(request $request)
    {
        $this->authorizeForUser($request->user('api'), 'Stock_Alerts', Product::class);

        $product_warehouse_data = product_warehouse::with('warehouse', 'product', 'productVariant')
            ->join('products', 'product_warehouse.product_id', '=', 'products.id')
            ->whereRaw('qte <= stock_alert')
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse);
                });
            })->where('product_warehouse.deleted_at', null)->get();

        $data = [];

        if ($product_warehouse_data->isNotEmpty()) {

            foreach ($product_warehouse_data as $product_warehouse) {
                if ($product_warehouse->qte <= $product_warehouse['product']->stock_alert) {
                    if ($product_warehouse->product_variant_id !== null) {
                        $item['code'] = variantCode($product_warehouse['productVariant'], $product_warehouse['product']->code);
                    } else {
                        $item['code'] = $product_warehouse['product']->code;
                    }
                    $item['quantity'] = $product_warehouse->qte;
                    $item['name'] = $product_warehouse['product']->name;
                    $item['warehouse'] = $product_warehouse['warehouse']->name;
                    $item['stock_alert'] = $product_warehouse['product']->stock_alert;
                    $data[] = $item;
                }
            }
        }

        $perPage = $request->limit; // How many items do you want to display.
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $collection = collect($data);
        // Get only the items you need using array_slice
        $data_collection = $collection->slice($offSet, $perPage)->values();

        $products = new LengthAwarePaginator($data_collection, count($data), $perPage, Paginator::resolveCurrentPage(), array('path' => Paginator::resolveCurrentPath()));
        $warehouses = Warehouse::where('deleted_at', null)->get(['id', 'name']);

        return response()->json([
            'products' => $products,
            'warehouses' => $warehouses,
        ]);
    }

    //---------------- Show Form Create Product ---------------\\

    public function create(Request $request)
    {

        $this->authorizeForUser($request->user('api'), 'create', Product::class);

        $categories = Category::ParentCategory()->where('deleted_at', null)->get(['id', 'name']);
        $brands = Brand::where('deleted_at', null)->get(['id', 'name']);
        $units = Unit::where('deleted_at', null)->where('base_unit', null)->get();


        $barcode = $this->genret_barcode();
        $colors = getAllColors();

        return response()->json([
            'taj_catalog' => \App\Services\TajCatalog::form(),
            'categories' => $categories,
            'brands' => $brands,
            'colors' => $colors,
            'code' => $barcode,
            'units' => $units,
        ]);

    }

    //---------------- Show Elements Barcode ---------------\\

    public function Get_element_barcode(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'barcode', Product::class);

        $warehouses = Warehouse::where('deleted_at', null)->get(['id', 'name']);
        $warehouse_id = getDefaultWareHouse();
        $paper_size = getDefaultSetting('paper_size');

        return response()->json([
            'warehouses' => $warehouses,
            'barcode' => ['warehouse_id' => $warehouse_id],
            'paper_size' => $paper_size,
        ]);

    }

    //------------ Barcode labels for every item of a purchase (by Ref, e.g. PR_5459) -----------------\\

    public function Get_barcode_purchase(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'barcode', Product::class);

        $purchase = DB::table('purchases')
            ->where('deleted_at', '=', null)
            ->where('Ref', $request->Ref)
            ->first();

        if (!$purchase) {
            return response()->json(['message' => 'not found'], 404);
        }

        $details = DB::table('purchase_details')
            ->join('products', 'products.id', '=', 'purchase_details.product_id')
            ->leftJoin('product_variants', 'product_variants.id', '=', 'purchase_details.product_variant_id')
            ->leftJoin('units', 'units.id', '=', 'purchase_details.purchase_unit_id')
            ->where('purchase_details.purchase_id', $purchase->id)
            ->orderBy('purchase_details.id')
            ->get([
                'purchase_details.quantity',
                'purchase_details.product_variant_id',
                'products.name',
                'products.code',
                'products.Type_barcode',
                'product_variants.code as variant_code',
                'product_variants.name as variant_name',
                'product_variants.color as variant_color',
                'units.operator',
                'units.operator_value',
            ]);

        $data = [];
        foreach ($details as $detail) {
            // One label per piece: convert the purchase unit (e.g. a box) to base units
            $qte = $detail->quantity;
            if ($detail->operator_value) {
                $qte = $detail->operator == '/' ? $qte / $detail->operator_value : $qte * $detail->operator_value;
            }

            $item['name'] = $detail->name;
            $item['Type_barcode'] = $detail->Type_barcode;
            if ($detail->product_variant_id) {
                $item['code'] = variantCode((object) ['code' => $detail->variant_code, 'name' => $detail->variant_name], $detail->code);
                $item['Variant'] = $detail->variant_name;
                $item['Variant_Color'] = $detail->variant_color;
                $parts = splitVariantColorSize($detail->variant_name, $detail->variant_color);
                $item['Variant_Color_Name'] = $parts['color'];
                $item['Variant_Size'] = $parts['size'];
            } else {
                $item['code'] = $detail->code;
                $item['Variant'] = null;
                $item['Variant_Color'] = null;
                $item['Variant_Color_Name'] = null;
                $item['Variant_Size'] = null;
            }
            $item['qte'] = (int) ceil($qte);

            $data[] = $item;
        }

        return response()->json([
            'Ref' => $purchase->Ref,
            'items' => $data,
        ]);
    }

    //---------------- Show Form Edit Product ---------------\\

    public function edit(Request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'update', Product::class);

        $Product = Product::where('deleted_at', '=', null)->findOrFail($id);

        $item['id'] = $Product->id;
        $item['code'] = $Product->code;
        $item['Type_barcode'] = $Product->Type_barcode;
        $item['name'] = $Product->name;
        if ($Product->category_id) {
            if (Category::where('id', $Product->category_id)
                ->where('deleted_at', '=', null)
                ->first()) {
                $item['category_id'] = $Product->category_id;
            } else {
                $item['category_id'] = '';
            }
        } else {
            $item['category_id'] = '';
        }

        if ($Product->sub_category_id) {
            if (SubCategory::where('id', $Product->sub_category_id)
                ->where('deleted_at', '=', null)
                ->first()) {
                $item['sub_category_id'] = $Product->sub_category_id;
            } else {
                $item['sub_category_id'] = '';
            }
        } else {
            $item['sub_category_id'] = '';
        }

        if ($Product->sub_sub_category_id) {
            if (SubSubCategory::where('id', $Product->sub_sub_category_id)
                ->where('deleted_at', '=', null)
                ->first()) {
                $item['sub_sub_category_id'] = $Product->sub_sub_category_id;
            } else {
                $item['sub_sub_category_id'] = '';
            }
        } else {
            $item['sub_sub_category_id'] = '';
        }

        if ($Product->brand_id) {
            if (Brand::where('id', $Product->brand_id)
                ->where('deleted_at', '=', null)
                ->first()) {
                $item['brand_id'] = $Product->brand_id;
            } else {
                $item['brand_id'] = '';
            }
        } else {
            $item['brand_id'] = '';
        }

        if ($Product->unit_id) {
            if (Unit::where('id', $Product->unit_id)
                ->where('deleted_at', '=', null)
                ->first()) {
                $item['unit_id'] = $Product->unit_id;
            } else {
                $item['unit_id'] = '';
            }

            if (Unit::where('id', $Product->unit_sale_id)
                ->where('deleted_at', '=', null)
                ->first()) {
                $item['unit_sale_id'] = $Product->unit_sale_id;
            } else {
                $item['unit_sale_id'] = '';
            }

            if (Unit::where('id', $Product->unit_purchase_id)
                ->where('deleted_at', '=', null)
                ->first()) {
                $item['unit_purchase_id'] = $Product->unit_purchase_id;
            } else {
                $item['unit_purchase_id'] = '';
            }

        } else {
            $item['unit_id'] = '';
        }

        $item['tax_method'] = $Product->tax_method;
        $item['price'] = $Product->price;
        $item['cost'] = $Product->cost;
        $item['stock_alert'] = $Product->stock_alert;
        $item['TaxNet'] = $Product->TaxNet;
        $item['reward_points_enabled'] = (bool) $Product->reward_points_enabled;
        $item['note'] = $Product->note ? $Product->note : '';
        $item['images'] = [];
        if ($Product->image != '' && $Product->image != 'no-image.png') {
            foreach (explode(',', $Product->image) as $img) {
                $path = public_path() . '/images/products/' . $img;
                if (file_exists($path)) {
                    $itemImg['name'] = $img;
                    $type = pathinfo($path, PATHINFO_EXTENSION);
                    $data = file_get_contents($path);
                    $itemImg['path'] = 'data:image/' . $type . ';base64,' . base64_encode($data);

                    $item['images'][] = $itemImg;
                }
            }
        } else {
            $item['images'] = [];
        }
        if ($Product->is_variant) {
            $item['is_variant'] = true;
            $productsVariants = ProductVariant::where('product_id', $id)
                ->where('deleted_at', null)
                ->get();
            foreach ($productsVariants as $variant) {
                $variant_item['id'] = $variant->id;
                $variant_item['text'] = $variant->name;
                $variant_item['code'] = $variant->code;
                $variant_item['qty'] = $variant->qty;
                $variant_item['product_id'] = $variant->product_id;
                $item['ProductVariant'][] = $variant_item;
            }
        } else {
            $item['is_variant'] = false;
            $item['ProductVariant'] = [];
        }

        $data = $item;
        $categories = Category::where('deleted_at', null)->get(['id', 'name']);
        $brands = Brand::where('deleted_at', null)->get(['id', 'name']);

        $product_units = Unit::where('id', $Product->unit_id)
            ->orWhere('base_unit', $Product->unit_id)
            ->where('deleted_at', null)
            ->get();


        // $product_units[] = Unit::where('id', $Product->unit_id)->where('deleted_at', null)->first();
        // $product_units_child = Unit::where('base_unit', $Product->unit_id)->where('deleted_at', null)->get();

        // if ($product_units_child->isNotEmpty()) {
        //     foreach ($product_units_child as $unit_child) {
        //         $product_units[] = $unit_child;
        //     }
        // }

        $units = Unit::where('deleted_at', null)
            ->where('base_unit', null)
            ->get();

        $upsales = product_upsale::where('product_id', $id)->get();
        $upsales_data = [];
        foreach ($upsales as $index => $upsale) {
            $upsales_data[$index]['quantity'] = $upsale->qty;
            $upsales_data[$index]['discount'] = $upsale->discount;
        }

        return response()->json([
            'product' => $data,
            'taj_catalog' => \App\Services\TajCatalog::form($id),
            'categories' => $categories,
            'brands' => $brands,
            'units' => $units,
            'units_sub' => $product_units,
            'upsales' => $upsales_data,
            'colors' => getAllColors(),
            // Stock to split between variants if the user adds them to a product that has none
            'stock_without_variants' => $Product->is_variant ? [] : $this->stockWithoutVariants($id)
                ->map(function ($qty, $warehouseId) {
                    return [
                        'warehouse_id' => $warehouseId,
                        'warehouse' => Warehouse::where('id', $warehouseId)->value('name'),
                        'qty' => (float) $qty,
                    ];
                })->values(),
        ]);

    }

    // import Products
    public function import_products(Request $request)
    {
        try {
            \DB::transaction(function () use ($request) {
                $file_upload = $request->file('products');
                $ext = pathinfo($file_upload->getClientOriginalName(), PATHINFO_EXTENSION);
                if ($ext != 'csv') {
                    return response()->json([
                        'msg' => 'must be in csv format',
                        'status' => false,
                    ]);
                } else {
                    $data = array();
                    $rowcount = 0;
                    if (($handle = fopen($file_upload, "r")) !== false) {

                        $max_line_length = defined('MAX_LINE_LENGTH') ? MAX_LINE_LENGTH : 10000;
                        $header = fgetcsv($handle, $max_line_length);
                        $header_colcount = count($header);
                        while (($row = fgetcsv($handle, $max_line_length)) !== false) {
                            $row_colcount = count($row);
                            if ($row_colcount == $header_colcount) {
                                $entry = array_combine($header, $row);
                                $data[] = $entry;
                            } else {
                                return null;
                            }
                            $rowcount++;
                        }
                        fclose($handle);
                    } else {
                        return null;
                    }


                    $warehouses = Warehouse::where('deleted_at', null)->pluck('id')->toArray();

                    //-- Create New Product
                    foreach ($data as $key => $value) {
                        $category = Category::firstOrCreate(['name' => $value['category']]);
                        $category_id = $category->id;

                        $unit = Unit::where(['ShortName' => $value['unit']])
                            ->orWhere(['name' => $value['unit']])->first();
                        $unit_id = $unit->id;

                        if ($value['brand'] != 'N/A' && $value['brand'] != '') {
                            $brand = Brand::firstOrCreate(['name' => $value['brand']]);
                            $brand_id = $brand->id;
                        } else {
                            $brand_id = null;
                        }
                        $Product = new Product;
                        $Product->name = $value['name'] == '' ? null : $value['name'];
                        $Product->code = $value['code'] == '' ? '11111111' : $value['code'];
                        $Product->Type_barcode = 'CODE128';
                        $Product->price = $value['price'];
                        $Product->cost = $value['cost'];
                        $Product->category_id = $category_id;
                        $Product->brand_id = $brand_id;
                        $Product->TaxNet = 0;
                        $Product->tax_method = 1;
                        $Product->note = $value['note'] ? $value['note'] : '';
                        $Product->unit_id = $unit_id;
                        $Product->unit_sale_id = $unit_id;
                        $Product->unit_purchase_id = $unit_id;
                        $Product->stock_alert = $value['stock_alert'] ? $value['stock_alert'] : 0;
                        $Product->is_variant = 0;
                        $Product->reward_points_enabled = 1;
                        $Product->image = 'no-image.png';
                        $Product->save();

                        if ($warehouses) {
                            foreach ($warehouses as $warehouse) {
                                $product_warehouse[] = [
                                    'product_id' => $Product->id,
                                    'warehouse_id' => $warehouse,
                                ];
                            }
                        }
                    }
                    if ($warehouses) {
                        product_warehouse::insert($product_warehouse);
                    }
                }
            }, 10);
            return response()->json([
                'status' => true,
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'error',
                'errors' => $e->errors(),
            ]);
        }

    }

    // Generate_random_code
    public function generate_random_code($value_code)
    {
        if ($value_code == '') {
            $gen_code = substr(number_format(time() * mt_rand(), 0, '', ''), 0, 8);
            $this->check_code_exist($gen_code);
        } else {
            $this->check_code_exist($value_code);
        }
    }


    // check_code_exist
    public function check_code_exist($code)
    {
        $check_code = Product::where('code', $code)->first();
        if ($check_code) {
            $this->generate_random_code($code);
        } else {
            return $code;
        }


    }


    //new generate code
    // A main barcode may not equal any active variant's sub barcode
    private function notVariantCode()
    {
        return function ($attribute, $value, $fail) {
            if (ProductVariant::where('code', trim($value))->whereNull('deleted_at')->exists()) {
                $fail('هذا الباركود مستخدم مسبقاً');
            }
        };
    }

    // Main barcodes run 1, 2, 3 ...: the first number no active product or variant uses yet
    // (same rule as the unique validation, so codes of deleted products are free again)
    public function genret_barcode()
    {
        $used = \DB::table('products')->whereNull('deleted_at')->whereRaw("code REGEXP '^[1-9][0-9]*$'")->pluck('code')
            ->merge(\DB::table('product_variants')->whereNull('deleted_at')->whereRaw("code REGEXP '^[1-9][0-9]*$'")->pluck('code'))
            ->flip();

        $next = 1;
        while ($used->has((string) $next)) {
            $next++;
        }

        return (string) $next;
    }

    public function check_bar($code)
    {
        $row = Product::where('code', $code)->first();
        if (isset($row)) {
            return false;
        } else {
            return true;
        }

    }


    // Stock of a product without variants, per warehouse, as [warehouse_id => qty] (zero rows left out)
    private function stockWithoutVariants($productId)
    {
        return product_warehouse::where('product_id', $productId)
            ->whereNull('deleted_at')
            ->whereNull('product_variant_id')
            ->groupBy('warehouse_id')
            ->selectRaw('warehouse_id, SUM(qte) as qte')
            ->pluck('qte', 'warehouse_id')
            ->filter(function ($qty) {
                return abs($qty) > 0.0001;
            });
    }

    // Reserved or held stock can't be moved, since those lines point at the old product/variant
    private function assertNoReservedStock($productId, array $variantIds = [null], $message = null)
    {
        $reservations = app(\App\Services\ReservationsService::class);
        foreach (Warehouse::whereNull('deleted_at')->pluck('id') as $warehouseId) {
            foreach ($variantIds as $variantId) {
                if ($reservations->reservedBaseQuantity($warehouseId, $productId, $variantId) > 0) {
                    throw ValidationException::withMessages([
                        'variant_stock' => [$message ?: 'لا يمكن تغيير متغيرات المنتج وعليه كمية محجوزة. ألغِ الحجز أو أكمله أولاً.'],
                    ]);
                }
            }
        }
    }

    // When a product without variants gets variants, the user splits its stock between them:
    // variant_stock is JSON [{name, qty: {warehouse_id: qty}}] and must add up to the old stock in every warehouse.
    // Returns [variant name => [warehouse_id => qty]].
    private function distributeStockToVariants(Request $request, $productId, array $requestVariants)
    {
        $oldStock = $this->stockWithoutVariants($productId);
        if ($oldStock->isEmpty()) {
            return [];
        }
        $this->assertNoReservedStock($productId);

        $variantNames = array_column($requestVariants, 'text');
        $distribution = [];
        foreach ((array) json_decode((string) $request->input('variant_stock'), true) as $row) {
            if (!isset($row['name']) || !in_array($row['name'], $variantNames, true)) {
                continue;
            }
            foreach ((array) ($row['qty'] ?? []) as $warehouseId => $qty) {
                if (!is_numeric($qty) || $qty < 0) {
                    throw ValidationException::withMessages([
                        'variant_stock' => ['كمية غير صحيحة للمتغير ' . $row['name']],
                    ]);
                }
                $distribution[$row['name']][$warehouseId] = (float) $qty;
            }
        }

        foreach ($oldStock as $warehouseId => $qty) {
            $total = array_sum(array_column($distribution, $warehouseId));
            if (abs($total - $qty) > 0.0001) {
                $warehouse = Warehouse::where('id', $warehouseId)->value('name');
                throw ValidationException::withMessages([
                    'variant_stock' => ['مجموع كميات المتغيرات في ' . $warehouse . ' (' . round($total, 4) . ') لا يساوي كمية المنتج الحالية (' . round($qty, 4) . ')'],
                ]);
            }
        }

        return $distribution;
    }

    // Build variant names from selected colors and sizes (either list may be empty)
    private function combineColorsAndSizes(array $colors, array $sizes)
    {
        $sizes = array_values(array_filter($sizes, function ($size) {
            return $size !== null && $size !== '';
        }));
        $variants = [];

        if (empty($colors)) {
            foreach ($sizes as $size) {
                $variants[] = ['name' => $size, 'color' => null];
            }
            return $variants;
        }

        foreach ($colors as $color) {
            $colorName = getColorByCode($color) ?? $color;
            if (empty($sizes)) {
                $variants[] = ['name' => $colorName, 'color' => $color];
            }
            foreach ($sizes as $size) {
                $variants[] = ['name' => $colorName . '-' . $size, 'color' => $color];
            }
        }

        return $variants;
    }
}
