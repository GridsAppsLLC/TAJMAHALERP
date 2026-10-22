<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Responses\ApiResponse;
use App\Models\Client;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\product_warehouse;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\RewardsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    public function store(Request $request)
    {
        $this->validate($request, [
            'customer_id' => 'required|integer',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.variant_id' => 'nullable|integer',
        ]);

        $client = Client::where('deleted_at', '=', null)->find($request->input('customer_id'));
        if (!$client) {
            return ApiResponse::error('customer_not_found', 'Customer was not found.', 404);
        }

        try {
            $result = DB::transaction(function () use ($request, $client) {
                $now = Carbon::now();
                $userId = $this->onlineUserId();
                $saleDetails = [];
                $warehouseId = null;
                $grandTotal = 0;
                $taxTotal = 0;

                $sale = Sale::create([
                    'is_pos' => 0,
                    'date' => $now,
                    'Ref' => $this->nextSaleRef(),
                    'client_id' => $client->id,
                    'GrandTotal' => 0,
                    'warehouse_id' => $this->defaultWarehouseId(),
                    'tax_rate' => 0,
                    'TaxNet' => 0,
                    'discount' => 0,
                    'shipping' => 0,
                    'statut' => 'completed',
                    'payment_statut' => 'paid',
                    'paid_amount' => 0,
                    'notes' => 'Online store checkout',
                    'user_id' => $userId,
                    'online_employee_name' => 'Online Store',
                    'type_sale' => Sale::$Sale_TYPE_ONLINE,
                ]);

                foreach ($request->input('items') as $item) {
                    $product = Product::with('unitSale')
                        ->where('deleted_at', '=', null)
                        ->where(function ($query) {
                            $query->where('is_active', 1)->orWhereNull('is_active');
                        })
                        ->find($item['product_id']);

                    if (!$product) {
                        throw new CheckoutException('product_not_found', 'A product in your bag was not found.', 404);
                    }

                    $variant = null;
                    if ((int) $product->is_variant === 1) {
                        $variant = empty($item['variant_id']) ? null : ProductVariant::where('deleted_at', '=', null)
                            ->where('product_id', $product->id)
                            ->find($item['variant_id']);

                        if (!$variant) {
                            throw new CheckoutException('variant_required', 'Please choose a size or color for ' . $product->name . '.', 422);
                        }
                    }
                    $itemName = $variant ? $product->name . ' (' . $variant->name . ')' : $product->name;

                    $quantity = (float) $item['quantity'];
                    $unit = $product->unitSale ?: Unit::find($product->unit_sale_id);
                    $baseQuantity = $this->baseQuantity($quantity, $unit);

                    $stockQuery = product_warehouse::lockForUpdate()
                        ->where('deleted_at', '=', null)
                        ->where('product_id', $product->id);
                    if ($variant) {
                        $stockQuery->where('product_variant_id', $variant->id);
                    } else {
                        $stockQuery->whereNull('product_variant_id');
                    }

                    $stock = $stockQuery
                        ->where('qte', '>=', $baseQuantity)
                        ->orderBy('warehouse_id')
                        ->first();

                    if (!$stock) {
                        throw new CheckoutException('out_of_stock', $itemName . ' is out of stock.', 409);
                    }

                    if ($warehouseId === null) {
                        $warehouseId = $stock->warehouse_id;
                        $sale->warehouse_id = $warehouseId;
                        $sale->save();
                    }

                    $stock->qte = (float) $stock->qte - $baseQuantity;
                    $stock->save();

                    $unitPrice = round((float) $product->price, 2);
                    $taxRate = (float) $product->TaxNet;
                    $taxMethod = (string) $product->tax_method;
                    $unitTax = $taxMethod === '1' && $taxRate > 0 ? round($unitPrice * $taxRate / 100, 2) : 0;
                    $lineTotal = round(($unitPrice + $unitTax) * $quantity, 2);

                    $grandTotal += $lineTotal;
                    $taxTotal += round($unitTax * $quantity, 2);

                    $saleDetails[] = [
                        'date' => $now,
                        'sale_id' => $sale->id,
                        'sale_unit_id' => $product->unit_sale_id,
                        'quantity' => $quantity,
                        'price' => $unitPrice,
                        'TaxNet' => $taxRate,
                        'tax_method' => $taxMethod,
                        'discount' => 0,
                        'discount_method' => '1',
                        'product_id' => $product->id,
                        'product_variant_id' => $variant ? $variant->id : null,
                        'total' => $lineTotal,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                SaleDetail::insert($saleDetails);

                $sale->GrandTotal = $grandTotal;
                $sale->TaxNet = $taxTotal;
                $sale->paid_amount = $grandTotal;
                $sale->payment_statut = 'paid';
                $sale->save();

                foreach ($saleDetails as $detail) {
                    addProductQuantityHelper($detail['product_id']);
                }

                app(RewardsService::class)->earnFromSale($sale->fresh(), $userId);

                $client->refresh();

                return [
                    'sale' => [
                        'id' => $sale->id,
                        'ref' => $sale->Ref,
                        'total' => $sale->GrandTotal,
                    ],
                    'customer' => $this->presentCustomer($client),
                ];
            }, 10);
        } catch (CheckoutException $exception) {
            return ApiResponse::error($exception->codeName(), $exception->getMessage(), $exception->status());
        }

        return ApiResponse::success($result, 201);
    }

    private function baseQuantity($quantity, ?Unit $unit)
    {
        if (!$unit || !$unit->operator_value) {
            return $quantity;
        }

        return $unit->operator === '/' ? $quantity / $unit->operator_value : $quantity * $unit->operator_value;
    }

    private function nextSaleRef()
    {
        $lastId = (int) DB::table('sales')->max('id');

        return 'ONL_' . mt_rand(1111, 9999) . '_' . ($lastId + 1);
    }

    private function defaultWarehouseId()
    {
        $warehouse = Warehouse::where('deleted_at', '=', null)->orderBy('id')->first();

        return $warehouse ? $warehouse->id : 1;
    }

    private function onlineUserId()
    {
        $user = User::where('deleted_at', '=', null)
            ->where('statut', 1)
            ->where(function ($query) {
                $query->where('username', 'online')
                    ->orWhere('username', 'support')
                    ->orWhere('username', 'admin');
            })
            ->orderByRaw("CASE username WHEN 'online' THEN 0 WHEN 'support' THEN 1 WHEN 'admin' THEN 2 ELSE 3 END")
            ->first();

        if ($user) {
            return $user->id;
        }

        return (int) User::where('deleted_at', '=', null)->where('statut', 1)->min('id');
    }

    private function presentCustomer(Client $client)
    {
        $rewards = app(RewardsService::class);

        return [
            'id' => $client->id,
            'code' => $client->code,
            'name' => $client->name,
            'phone' => $client->phone,
            'email' => $client->email,
            'points' => (int) $client->reward_points,
            'points_earned' => (int) $client->reward_points_earned,
            'points_redeemed' => (int) $client->reward_points_redeemed,
            'points_value' => $rewards->currencyValue($client->reward_points),
            'reward_status' => $client->reward_status,
        ];
    }
}

class CheckoutException extends \RuntimeException
{
    private $codeName;
    private $status;

    public function __construct($codeName, $message, $status)
    {
        parent::__construct($message);
        $this->codeName = $codeName;
        $this->status = $status;
    }

    public function codeName()
    {
        return $this->codeName;
    }

    public function status()
    {
        return $this->status;
    }
}
