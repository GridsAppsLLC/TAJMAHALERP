<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Client;
use App\Models\PaymentSale;
use App\Models\Product;
use App\Models\product_upsale;
use App\Models\Setting;
use App\Models\ProductVariant;
use App\Models\product_warehouse;
use App\Models\PaymentWithCreditCard;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SubCategory;
use App\Models\SubSubCategory;
use App\Models\Unit;
use App\Models\SaleDetail;
use App\Models\OnlineEmployee;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\RewardsService;
use App\Services\ReservationDepositCashService;
use App\Services\ReservationsService;
use App\utils\helpers;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Stripe;
use Illuminate\Support\Facades\Log;

class PosController extends BaseController
{

    //------------ Create New  POS --------------\\

    // Tells a scan that matched nothing on the POS screen why: unknown code, no stock, or list out of date.
    public function BarcodeStatus(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'Sales_pos', Sale::class);
        $request->validate(['code' => 'required|string', 'warehouse_id' => 'required|integer']);

        $code = trim($request->code);
        $variant = ProductVariant::where('code', $code)->where('deleted_at', '=', null)->first();
        $product = Product::where('deleted_at', '=', null)
            ->where($variant ? ['id' => $variant->product_id] : ['code' => $code])
            ->first();

        if (!$product) {
            return response()->json(['status' => 'unknown']);
        }

        $reserved = app(ReservationsService::class)->reservedBaseQuantitiesForWarehouse($request->warehouse_id, $product->id);
        $stock = product_warehouse::where('product_id', $product->id)
            ->where('warehouse_id', $request->warehouse_id)
            ->where('deleted_at', '=', null)
            ->when($variant, function ($query) use ($variant) {
                return $query->where('product_variant_id', $variant->id);
            })
            ->get()->sum(function ($row) use ($reserved) {
                $key = $row->product_id . ':' . ($row->product_variant_id ?: '');
                return max(0, (float) $row->qte - ($reserved[$key] ?? 0));
            });

        return response()->json([
            'status' => $stock > 0 ? 'available' : 'out_of_stock',
            'name' => $product->name,
            'code' => $code,
        ]);
    }

    public function CreatePOS(Request $request, ReservationsService $reservations)
    {

        $this->authorizeForUser($request->user('api'), 'Sales_pos', Sale::class);

        request()->validate([
            'client_id' => 'required',
            'warehouse_id' => 'required',
            'payment.amount' => 'required',
        ]);

        if (strtolower(Auth::user()->username) === 'online' && !$request->filled('online_user_id')) {
            throw ValidationException::withMessages([
                'online_user_id' => ['اختار موظفة الأونلاين'],
            ]);
        }

        $saleType = (in_array($request->input('type_sale'), ['create_sale_online', Sale::$Sale_TYPE_ONLINE], true) || strtolower(Auth::user()->username) === 'online')
            ? Sale::$Sale_TYPE_ONLINE : Sale::$Sale_TYPE_OFFLINE;
        $shipping = \App\Services\OnlineSaleEditGuard::shippingForNewSale($saleType, $request->input('shipping'));

        $item = \DB::transaction(function () use ($request, $reservations, $saleType, $shipping) {
            $helpers = new helpers();
            $role = Auth::user()->roles()->first();
            $view_records = Role::findOrFail($role->id)->inRole('record_view');
            $order = new Sale;

            $order->is_pos = 1;
            $order->date = Carbon::now();
            $order->notes = $request->payment['notes'];

            $order->Ref = app('App\Http\Controllers\SalesController')->getNumberOrder();
            $order->client_id = $request->client_id;
            $order->warehouse_id = $request->warehouse_id;
            $order->tax_rate = $request->tax_rate;
            $order->TaxNet = $request->TaxNet;
            $order->discount = $request->discount;
            $order->shipping = $shipping;
            $order->GrandTotal = $request->GrandTotal;
            $order->statut = 'completed';
            $order->type_sale = $saleType;

            $saleUserId = null;
            if ($request->filled('online_user_id') && strtolower(Auth::user()->username) === 'online') {
                $onlineEmployee = trim($request->online_user_id);
                $saleUserId = User::where('statut', 1)
                    ->whereNull('deleted_at')
                    ->where(function ($query) use ($onlineEmployee) {
                        $query->where('id', $onlineEmployee)
                            ->orWhere('username', $onlineEmployee)
                            ->orWhereRaw("TRIM(CONCAT(COALESCE(firstname, ''), ' ', COALESCE(lastname, ''))) = ?", [$onlineEmployee]);
                    })
                    ->value('id');
            }

            $order->user_id = $saleUserId ?: Auth::user()->id;
            $order->online_employee_name = strtolower(Auth::user()->username) === 'online'
                ? trim($request->online_user_id)
                : null;

            $order->save();

            $redeemTransaction = app(RewardsService::class)->redeemForSale(
                $order,
                $request->input('reward_points_to_redeem', 0),
                $order->user_id
            );

            // Apply the redeemed points value as a discount on the invoice total.
            if ($redeemTransaction) {
                $redeemValue = (float) $redeemTransaction->currency_value;
                if ($redeemValue > 0) {
                    $order->GrandTotal = max(0, (float) $order->GrandTotal - $redeemValue);
                    $order->save();
                }
            }
            $order->refresh();

            $data = $request['details'];
            if (empty($data)) {
                throw ValidationException::withMessages(['details' => ['أضف منتجات إلى الفاتورة']]);
            }
            // Locks stock rows and checks the summed quantity per product/variant (after reservations).
            $reservations->assertAvailableForLines($order->warehouse_id, $data);

            $productQuantityReportIds = [];
            foreach ($data as $key => $value) {

                $unit = Unit::where('id', $value['sale_unit_id'])
                    ->first();
                $orderDetails[] = [
                    'date' => Carbon::now(),
                    'sale_id' => $order->id,
                    'sale_unit_id' => $value['sale_unit_id'],
                    'quantity' => $value['quantity'],
                    'product_id' => $value['product_id'],
                    'product_variant_id' => $value['product_variant_id'],
                    'total' => $value['subtotal'],
                    'price' => $value['Unit_price'],
                    'TaxNet' => $value['tax_percent'],
                    'tax_method' => $value['tax_method'],
                    'discount' => $value['discount'],
                    // An emptied field arrives as null; extra_discount* are NOT NULL, and MySQL rejects
                    // the null outright when the invoice has a single line.
                    'extra_discount' => (float) ($value['extra_discount'] ?? 0),
                    'extra_discount_dynamic' => (float) ($value['extra_discount_dynamic'] ?? 0),
                    'discount_method' => $value['discount_Method'],
                ];

                if ($value['product_variant_id'] !== null) {
                    $product_warehouse = product_warehouse::lockForUpdate()->where('warehouse_id', $order->warehouse_id)
                        ->where('product_id', $value['product_id'])->where('product_variant_id', $value['product_variant_id'])
                        ->first();
                    if (!$product_warehouse) {
                        throw ValidationException::withMessages(['الكمية تتجاوز الكمية المتوفرة في المخزون للمنتج : '.$value['name'].' ( '.$value['code'].' ) ']);
                    }
                    if ($unit && $product_warehouse) {
                        if ($unit->operator == '/') {
                            $product_warehouse->qte -= $value['quantity'] / $unit->operator_value;
                        } else {
                            $product_warehouse->qte -= $value['quantity'] * $unit->operator_value;
                        }
                        $product_warehouse->save();
                    }

                } else {
                    $product_warehouse = product_warehouse::lockForUpdate()->where('warehouse_id', $order->warehouse_id)
                        ->where('product_id', $value['product_id'])
                        ->whereNull('product_variant_id')
                        ->first();
                    if (!$product_warehouse) {
                        throw ValidationException::withMessages(['الكمية تتجاوز الكمية المتوفرة في المخزون للمنتج : '.$value['name'].' ( '.$value['code'].' ) ']);
                    }
                    if ($unit && $product_warehouse) {
                        if ($unit->operator == '/') {
                            $product_warehouse->qte -= $value['quantity'] / $unit->operator_value;
                        } else {
                            $product_warehouse->qte -= $value['quantity'] * $unit->operator_value;
                        }
                        $product_warehouse->save();
                    }
                }
                $productQuantityReportIds[] = $value['product_id'];
            }

            SaleDetail::insert($orderDetails);

            $productQuantityReportIds = array_unique($productQuantityReportIds);
            if (!empty($productQuantityReportIds)) {
                // Keep the same inventory history behavior, but calculate the global cost once per invoice.
                addHistoryTotalCostProductBD();
                foreach ($productQuantityReportIds as $productId) {
                    addProductQuantityReport($productId, getCurrentProductQTY($productId));
                }
            }

            $sale = Sale::findOrFail($order->id);
            // Check If User Has Permission view All Records
            if (!$view_records) {
                // Check If User->id === sale->id
                $this->authorizeForUser($request->user('api'), 'check_record', $sale);
            }

            // No try/catch here: any payment failure must roll back the whole sale (stock, rewards),
            // not leave a committed invoice without its payment.
            // The customer's deposit pays first; only the rest is taken as a new payment.
            $depositPaid = $request->input('payment.use_deposit')
                ? app(ReservationDepositCashService::class)->payFromDeposits($sale, Auth::id())
                : 0;
            $requestedPaymentAmount = (float) $request->payment['amount'];
            $paymentAmount = max(0, min($requestedPaymentAmount, (float) $sale->GrandTotal - $depositPaid));
            $receivedAmount = isset($request->payment['received_amount'])
                ? (float) $request->payment['received_amount']
                : $paymentAmount;
            $paymentChange = number_format(max(0, $receivedAmount - $paymentAmount), 2, '.', '');

            $total_paid = (float) $sale->paid_amount + $depositPaid + $paymentAmount;
            $due = $sale->GrandTotal - $total_paid;

            if ($due === 0.0 || $due < 0.0) {
                $payment_statut = 'paid';
            } else if ($due != $sale->GrandTotal) {
                $payment_statut = 'partial';
            } else if ($due == $sale->GrandTotal) {
                $payment_statut = 'unpaid';
            }

            if ($paymentAmount > 0) {
                if ($request->payment['Reglement'] == 'credit card') {
                    $Client = Client::whereId($request->client_id)->first();
                    Stripe\Stripe::setApiKey(config('app.STRIPE_SECRET'));

                    $PaymentWithCreditCard = PaymentWithCreditCard::where('customer_id', $request->client_id)->first();
                    if (!$PaymentWithCreditCard) {
                        // Create a Customer
                        $customer = \Stripe\Customer::create([
                            'source' => $request->token,
                            'email' => $Client->email,
                        ]);

                        // Charge the Customer instead of the card:
                        $charge = \Stripe\Charge::create([
                            'amount' => $paymentAmount * 100,
                            'currency' => 'usd',
                            'customer' => $customer->id,
                        ]);
                        $PaymentCard['customer_stripe_id'] = $customer->id;

                    } else {
                        $customer_id = $PaymentWithCreditCard->customer_stripe_id;
                        $charge = \Stripe\Charge::create([
                            'amount' => $paymentAmount * 100,
                            'currency' => 'usd',
                            'customer' => $customer_id,
                        ]);
                        $PaymentCard['customer_stripe_id'] = $customer_id;
                    }

                    $PaymentSale = new PaymentSale();
                    $PaymentSale->sale_id = $order->id;
                    $PaymentSale->Ref = app('App\Http\Controllers\PaymentSalesController')->getNumberOrder();
                    $PaymentSale->date = Carbon::now();
                    $PaymentSale->Reglement = $request->payment['Reglement'];
                    $PaymentSale->montant = $paymentAmount;
                    $PaymentSale->change = $paymentChange;
                    $PaymentSale->notes = $request->payment['notes'];
                    $PaymentSale->user_id = $order->user_id;
                    $PaymentSale->save();

                    $sale->update([
                        'paid_amount' => $total_paid,
                        'payment_statut' => $payment_statut,
                    ]);

                    $PaymentCard['customer_id'] = $request->client_id;
                    $PaymentCard['payment_id'] = $PaymentSale->id;
                    $PaymentCard['charge_id'] = $charge->id;
                    PaymentWithCreditCard::create($PaymentCard);

                    // Paying Method Cash
                } else {

                    PaymentSale::create([
                        'sale_id' => $order->id,
                        'Ref' => app('App\Http\Controllers\PaymentSalesController')->getNumberOrder(),
                        'date' => Carbon::now(),
                        'Reglement' => $request->payment['Reglement'],
                        'montant' => $paymentAmount,
                        'change' => $paymentChange,
                        'notes' => $request->payment['notes'],
                        'user_id' => $order->user_id,
                    ]);

                    $sale->update([
                        'paid_amount' => $total_paid,
                        'payment_statut' => $payment_statut,
                    ]);
                }
            } else if ($depositPaid > 0) {
                $sale->update([
                    'paid_amount' => $total_paid,
                    'payment_statut' => $payment_statut,
                ]);
            } else if ((float) $sale->GrandTotal <= 0) {
                $sale->update([
                    'paid_amount' => 0,
                    'payment_statut' => 'paid',
                ]);
            }


//            dd($order,$orderDetails,Carbon::now());

            app(RewardsService::class)->earnFromSale($order->fresh(), $order->user_id);

            return $order->id;

        }, 10);


        return response()->json(['success' => true, 'id' => $item]);

    }

    // Deposit balance the selected customer can spend at the till.
    public function ClientDeposit(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'Sales_pos', Sale::class);

        return response()->json([
            'balance' => round((float) app(ReservationDepositCashService::class)->clientDeposits($id)->sum('amount'), 2),
        ]);
    }

    //------------ Get Products--------------\\

    public function GetProductsByParametre(request $request, ReservationsService $reservations)
    {
        $this->authorizeForUser($request->user('api'), 'Sales_pos', Sale::class);
        // How many items do you want to display.
        $perPage = 8;
        $pageStart = \Request::get('page', 1);

        $order = $request->typePosProductFilter == "no_filter" ? 'id' : $request->typePosProductFilter;
        $dir = $request->typePosProductFilterSort == "Highest" ? 'desc' : 'asc';

        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        $query = $request->query;

        $product_warehouse_data = product_warehouse::where('warehouse_id', $request->warehouse_id)
            ->with(['product', 'product.unitSale','product.upsales'])
            ->where(function ($q) use ($request) {
                $search = trim($request->input('query', ''));
                // Names match partly, codes only exactly (305 must not bring every code containing 305)
                $q->whereHas('product', function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%');
                    if ($search !== '') {
                        $q->orWhere('code', $search);
                    }
                })->when($search !== '', function ($q) use ($search) {
                    $q->orWhereHas('productVariant', function ($q) use ($search) {
                        $q->where('code', $search);
                    });
                });
            })
            ->where('deleted_at', '=', null)
            ->where(function ($query) use ($request) {
                if ($request->stock == '1') {
                    return $query->where('qte', '>', 0);
                }

            })
            // Filter
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('category_id'), function ($query) use ($request) {
                    return $query->whereHas('product', function ($q) use ($request) {
                        $q->where('category_id', '=', $request->category_id);
                    });
                });
            })->where(function ($query) use ($request) {
                return $query->when($request->filled('sub_category_id'), function ($query) use ($request) {
                    return $query->whereHas('product', function ($q) use ($request) {
                        $q->where('sub_category_id', '=', $request->sub_category_id);
                    });
                });
            })->where(function ($query) use ($request) {
                return $query->when($request->filled('sub_sub_category_id'), function ($query) use ($request) {
                    return $query->whereHas('product', function ($q) use ($request) {
                        $q->where('sub_sub_category_id', '=', $request->sub_sub_category_id);
                    });
                });
            })
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('brand_id'), function ($query) use ($request) {
                    return $query->whereHas('product', function ($q) use ($request) {
                        $q->where('brand_id', '=', $request->brand_id);
                    });
                });
            });

        $totalRows = $product_warehouse_data->count();

        $product_warehouse_data = $product_warehouse_data
//            ->offset($offSet)
//            ->limit($perPage)
            ->get();

//dd(count($product_warehouse_data),$totalRows);

        if ($order == "Qty")
            $order = "qte_sale";
        elseif ($order == "Price")
            $order = "Net_price";
        else
            $order = "id";

        foreach ($product_warehouse_data as $product_warehouse) {
            if ($product_warehouse->product_variant_id) {
                $productsVariants = ProductVariant::where('product_id', $product_warehouse->product_id)
                    ->where('id', $product_warehouse->product_variant_id)
                    ->where('deleted_at', null)
                    ->first();

                $item['product_variant_id'] = $product_warehouse->product_variant_id;
                $item['Variant'] = $productsVariants->name;
                $item['Variant_Color'] = $productsVariants->color ?: '#FFFFFF';
                $parts = splitVariantColorSize($productsVariants->name, $productsVariants->color);
                $item['Variant_Color_Name'] = $parts['color'];
                $item['Variant_Size'] = $parts['size'];
                $item['code'] = variantCode($productsVariants, $product_warehouse['product']->code);

            } else if ($product_warehouse->product_variant_id === null) {
                $item['product_variant_id'] = null;
                $item['Variant'] = null;
                // White by default; $item is reused, so without this it kept the previous variant's color
                $item['Variant_Color'] = '#FFFFFF';
                $item['Variant_Color_Name'] = null;
                $item['Variant_Size'] = null;
                $item['code'] = $product_warehouse['product']->code;
            }

            $item['id'] = $product_warehouse->product_id;
            $item['barcode'] = $product_warehouse['product']->code;
            $item['name'] = $product_warehouse['product']->name;

            $firstimage = explode(',', $product_warehouse['product']->image);

            $item['image'] = $firstimage[0];

            if ($product_warehouse['product']['unitSale']->operator == '/') {
                $available_base = $reservations->availableBaseQuantity(
                    $request->warehouse_id,
                    $product_warehouse->product_id,
                    $product_warehouse->product_variant_id
                );
                $reserved_base = max(0, (float) $product_warehouse->qte - $available_base);
                $item['qte_sale'] = $available_base * $product_warehouse['product']['unitSale']->operator_value;
                $item['reserved_qte'] = $reserved_base * $product_warehouse['product']['unitSale']->operator_value;
                $price = $product_warehouse['product']->price / $product_warehouse['product']['unitSale']->operator_value;

            } else {
                $available_base = $reservations->availableBaseQuantity(
                    $request->warehouse_id,
                    $product_warehouse->product_id,
                    $product_warehouse->product_variant_id
                );
                $reserved_base = max(0, (float) $product_warehouse->qte - $available_base);
                $item['qte_sale'] = $available_base / $product_warehouse['product']['unitSale']->operator_value;
                $item['reserved_qte'] = $reserved_base / $product_warehouse['product']['unitSale']->operator_value;
                $price = $product_warehouse['product']->price * $product_warehouse['product']['unitSale']->operator_value;

            }

            $item['unitSale'] = $product_warehouse['product']['unitSale']->ShortName;
            $item['upsales'] = $product_warehouse['product']['upsales'];
            $item['qte'] = $product_warehouse->qte;
            $item['qte_available'] = $available_base;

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

        // While searching, closest matches first: exact code, then names starting with the text, then the rest
        $search = mb_strtolower(trim($request->input('query', '')));
        $data = collect($data)->map(function ($item) use ($search) {
            $name = mb_strtolower($item['name']);
            if ($search === '') {
                $item['search_rank'] = 0;
            } else if (mb_strtolower($item['code']) === $search || mb_strtolower($item['barcode']) === $search) {
                $item['search_rank'] = 0;
            } else if (mb_strpos($name, $search) === 0) {
                $item['search_rank'] = 1;
            } else {
                $item['search_rank'] = 2;
            }
            return $item;
        });

        $data = $data->sortBy([['search_rank', 'asc'], [$order, $dir]])
            ->skip($offSet)->take($perPage)->values()->toArray();

        $sub_categories = SubCategory::where('deleted_at', '=', null);
        if ($request->category_id)
            $sub_categories = $sub_categories->where('category_id', $request->category_id);

        $sub_sub_categories = SubSubCategory::where('deleted_at', '=', null);
        if ($request->category_id)
            $sub_sub_categories = $sub_sub_categories->where('sub_category_id', $request->sub_category_id);


        $sub_categories = $sub_categories->get(['id', 'name']);
        $sub_sub_categories = $sub_sub_categories->get(['id', 'name']);


        return response()->json([
            'products' => $data,
            'sub_categories' => $sub_categories,
            'sub_sub_categories' => $sub_sub_categories,
            'totalRows' => $totalRows,
        ]);
    }

    //--------------------- Get Element POS ------------------------\\

    public function GetELementPos(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'Sales_pos', Sale::class);

        $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
        $clients = Client::where('deleted_at', '=', null)->get(['id', 'name', 'code', 'phone', 'reward_points']);
        $onlineEmployeeNames = [
            'هدى قاسم',
            'بتول ابو سمري',
            'ليان عفانة',
            'مي عربي',
            'ياسمين ورني',
            'سميرة الخطيب',
            'دانا أبو فارة',
        ];

        $matchedOnlineUsers = User::where('deleted_at', '=', null)
            ->where('statut', 1)
            ->where(function ($query) use ($onlineEmployeeNames) {
                foreach ($onlineEmployeeNames as $name) {
                    $query->orWhereRaw("TRIM(CONCAT(COALESCE(firstname, ''), ' ', COALESCE(lastname, ''))) = ?", [$name])
                        ->orWhere('username', $name);
                }
            })
            ->orderBy('username')
            ->get(['id', 'username', 'firstname', 'lastname'])
            ->map(function ($user) use ($onlineEmployeeNames) {
                $fullName = trim($user->firstname . ' ' . $user->lastname);
                $user->display_name = collect($onlineEmployeeNames)->first(function ($name) use ($user, $fullName) {
                    return $name === $fullName || $name === $user->username;
                }) ?: ($fullName ?: $user->username);

                return $user;
            })
            ->sortBy(function ($user) use ($onlineEmployeeNames) {
                $index = array_search($user->display_name, $onlineEmployeeNames);
                return $index === false ? 999 : $index;
            })
            ->values();

        $onlineUsers = collect($onlineEmployeeNames)->map(function ($name) use ($matchedOnlineUsers) {
            $user = $matchedOnlineUsers->firstWhere('display_name', $name);

            return [
                'id' => $user ? $user->id : $name,
                'username' => $user ? $user->username : $name,
                'firstname' => '',
                'lastname' => '',
                'display_name' => $name,
            ];
        })->values();

        $onlineUsers = OnlineEmployee::activeForSelect();
        $settings = Setting::where('deleted_at', '=', null)->first();
        if ($settings->warehouse_id) {
            if (Warehouse::where('id', $settings->warehouse_id)->where('deleted_at', '=', null)->first()) {
                $defaultWarehouse = $settings->warehouse_id;
            } else {
                $defaultWarehouse = '';
            }
        } else {
            $defaultWarehouse = '';
        }
        $defaultWarehouse = $this->getMainWarehouseId($defaultWarehouse);

        if ($settings->client_id) {
            if (Client::where('id', $settings->client_id)->where('deleted_at', '=', null)->first()) {
                $defaultClient = $settings->client_id;
            } else {
                $defaultClient = '';
            }
        } else {
            $defaultClient = '';
        }
        $categories = Category::ParentCategory()->where('deleted_at', '=', null)->get(['id', 'name']);
        $sub_categories = SubCategory::where('deleted_at', '=', null)->get(['id', 'name']);
        $sub_sub_categories = SubSubCategory::where('deleted_at', '=', null)->get(['id', 'name']);
        $brands = Brand::where('deleted_at', '=', null)->get();
        $stripe_key = config('app.STRIPE_KEY');

        return response()->json([
            'stripe_key' => $stripe_key,
            'brands' => $brands,
            'defaultWarehouse' => $defaultWarehouse,
            'defaultClient' => $defaultClient,
            'clients' => $clients,
            'online_users' => $onlineUsers,
            'warehouses' => $warehouses,
            'categories' => $categories,
            'sub_categories' => $sub_categories,
            'sub_sub_categories' => $sub_sub_categories,
        ]);
    }


    public function GetExtraDiscountDynamic(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'Sales_pos', Sale::class);

        $product_upsale = product_upsale::where(['product_id' => $request->input('product_id'), 'qty' => $request->input('qty')])->first();

        return response()->json([
            'discount' => $product_upsale ? $product_upsale->discount : 0
        ]);
    }

}
