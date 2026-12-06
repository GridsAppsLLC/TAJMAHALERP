<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\PaymentSale;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Reservation;
use App\Models\ReservationDeposit;
use App\Models\ReservationDepositLog;
use App\Models\ReservationDetail;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Models\product_warehouse;
use App\Services\ReservationsService;
use App\Services\ReservationDepositCashService;
use App\Services\ReservationDepositHistory;
use App\Services\RewardsService;
use App\utils\helpers;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ReservationController extends BaseController
{
    public function index(Request $request, ReservationsService $reservations)
    {
        $this->authorizeFeatureOr($request, 'reservations_admin', 'view', Sale::class);
        $reservations->expireOldReservations();

        $perPage = $request->limit ?: 25;
        $pageStart = \Request::get('page', 1);
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField ?: 'id';
        $dir = $request->SortType == 'none' ? 'desc' : ($request->SortType ?: 'desc');

        $query = Reservation::with('client', 'warehouse', 'user', 'details.product')
            ->where('deleted_at', '=', null)
            ->where(function ($query) use ($request) {
                if ($request->filled('search')) {
                    $search = trim($request->search);
                    $query->where('Ref', 'LIKE', "%{$search}%")
                        ->orWhereHas('client', function ($clientQuery) use ($search) {
                            $clientQuery->where('name', 'LIKE', "%{$search}%")
                                ->orWhere('phone', 'LIKE', "%{$search}%")
                                ->orWhere('phone2', 'LIKE', "%{$search}%")
                                ->orWhere('code', 'LIKE', "%{$search}%");
                        });
                }
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                return $query->where('status', $request->status);
            });

        $totalRows = $query->count();
        $rows = $query->offset($offSet)->limit($perPage)->orderBy($order, $dir)->get();

        return response()->json([
            'reservations' => $rows->map(function ($reservation) {
                return $this->formatReservation($reservation);
            }),
            'totalRows' => $totalRows,
        ]);
    }

    public function getElements(Request $request)
    {
        $this->authorizeFeatureOr($request, 'reservations_admin', 'view', Sale::class);

        return response()->json([
            'clients' => Client::where('deleted_at', '=', null)->get(['id', 'name', 'phone', 'phone2', 'code']),
            'warehouses' => Warehouse::where('deleted_at', '=', null)->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, ReservationsService $reservations)
    {
        $this->authorizeFeatureOr($request, 'reservations_admin', 'create', Sale::class);

        $request->validate([
            'client_id' => 'required',
            'warehouse_id' => 'required',
            'details' => 'required|array|min:1',
            'GrandTotal' => 'required|numeric|min:0',
            'deposit_amount' => 'nullable|numeric|min:0',
        ]);

        $id = DB::transaction(function () use ($request, $reservations) {
            foreach ($request->details as $detail) {
                $reservations->assertAvailable($request->warehouse_id, $detail);
            }

            $reservation = Reservation::create([
                'Ref' => $this->getNumberOrder(),
                'client_id' => $request->client_id,
                'warehouse_id' => $request->warehouse_id,
                'user_id' => Auth::user()->id,
                'date' => Carbon::now(),
                'expires_at' => $request->expires_at ?: Carbon::now()->addDays((int) ($request->duration_days ?: 1)),
                'status' => Reservation::STATUS_ACTIVE,
                'tax_rate' => $request->tax_rate ?: 0,
                'TaxNet' => $request->TaxNet ?: 0,
                'discount' => $request->discount ?: 0,
                'shipping' => $request->shipping ?: 0,
                'GrandTotal' => $this->linesTotal($request->details),
                'deposit_amount' => $request->deposit_amount ?: 0,
                'deposit_reglement' => $request->deposit_reglement,
                'remaining_amount' => max(0, $this->linesTotal($request->details) - (float) ($request->deposit_amount ?: 0)),
                'notes' => $request->notes,
            ]);

            foreach ($request->details as $detail) {
                ReservationDetail::create([
                    'date' => Carbon::now(),
                    'reservation_id' => $reservation->id,
                    'sale_unit_id' => $detail['sale_unit_id'] ?? null,
                    'quantity' => $detail['quantity'],
                    'product_id' => $detail['product_id'],
                    'product_variant_id' => $detail['product_variant_id'] ?? null,
                    'total' => $detail['subtotal'] ?? $detail['total'],
                    'price' => $detail['Unit_price'] ?? $detail['price'],
                    'TaxNet' => $detail['tax_percent'] ?? $detail['TaxNet'] ?? 0,
                    'tax_method' => $detail['tax_method'] ?? '1',
                    'discount' => $detail['discount'] ?? 0,
                    'discount_method' => $detail['discount_Method'] ?? $detail['discount_method'] ?? '1',
                ]);
            }

            if ((float) $reservation->deposit_amount > 0) {
                $deposit = ReservationDeposit::create([
                    'Ref' => app('App\Http\Controllers\ReservationDepositController')->getNumberOrder(),
                    'reservation_id' => $reservation->id,
                    'client_id' => $reservation->client_id,
                    'received_by' => Auth::user()->id,
                    'amount' => $reservation->deposit_amount,
                    'reservation_total' => $reservation->GrandTotal,
                    'remaining_amount' => $reservation->remaining_amount,
                    'Reglement' => $reservation->deposit_reglement,
                    'status' => ReservationDeposit::STATUS_ACTIVE,
                    'paid_at' => Carbon::now(),
                    'notes' => $request->notes,
                ]);

                app(ReservationDepositCashService::class)->sync($deposit, Auth::id());
                app(ReservationDepositHistory::class)->received($deposit, Auth::id());

                ReservationDepositLog::create([
                    'reservation_deposit_id' => $deposit->id,
                    'user_id' => Auth::user()->id,
                    'action' => 'created',
                    'notes' => 'Reservation deposit ' . $reservation->Ref,
                ]);
            }

            return $reservation->id;
        }, 10);

        return response()->json(['success' => true, 'id' => $id]);
    }

    public function show(Request $request, $id)
    {
        $this->authorizeFeatureOr($request, 'reservations_admin', 'view', Sale::class);
        $reservation = Reservation::with('client', 'warehouse', 'user', 'details.product', 'details.productVariant')->findOrFail($id);

        return response()->json($this->formatReservation($reservation, true));
    }

    public function update(Request $request, ReservationsService $reservations, $id)
    {
        $this->authorizeFeatureOr($request, 'reservations_admin', 'update', Sale::class);

        $request->validate([
            'client_id' => 'required',
            'warehouse_id' => 'required',
            'details' => 'required|array|min:1',
            'GrandTotal' => 'required|numeric|min:0',
            'deposit_amount' => 'nullable|numeric|min:0',
            'duration_days' => 'nullable|integer|min:1|max:36500',
            'expires_at' => 'nullable|date',
        ]);

        DB::transaction(function () use ($request, $reservations, $id) {
            $reservation = Reservation::with('details')->lockForUpdate()->findOrFail($id);
            $reservation->setRelation('deposit', $reservation->deposit()->lockForUpdate()->first());

            if ($reservation->status !== Reservation::STATUS_ACTIVE ||
                ($reservation->expires_at && $reservation->expires_at->isPast())) {
                throw ValidationException::withMessages(['reservation' => 'لا يمكن تعديل حجز غير فعال.']);
            }

            foreach ($request->details as $detail) {
                $reservations->assertAvailable($request->warehouse_id, $detail, $reservation->id);
            }

            $reservation->update([
                'client_id' => $request->client_id,
                'warehouse_id' => $request->warehouse_id,
                'expires_at' => $reservations->updatedExpiry(
                    $reservation->date, $reservation->expires_at, $request->duration_days, $request->expires_at
                ),
                'tax_rate' => $request->tax_rate ?: 0,
                'TaxNet' => $request->TaxNet ?: 0,
                'discount' => $request->discount ?: 0,
                'shipping' => $request->shipping ?: 0,
                'GrandTotal' => $this->linesTotal($request->details),
                'deposit_amount' => $request->deposit_amount ?: 0,
                'deposit_reglement' => $request->deposit_reglement,
                'remaining_amount' => max(0, $this->linesTotal($request->details) - (float) ($request->deposit_amount ?: 0)),
                'notes' => $request->notes,
            ]);

            $reservation->details()->delete();
            foreach ($request->details as $detail) {
                ReservationDetail::create([
                    'date' => Carbon::now(),
                    'reservation_id' => $reservation->id,
                    'sale_unit_id' => $detail['sale_unit_id'] ?? null,
                    'quantity' => $detail['quantity'],
                    'product_id' => $detail['product_id'],
                    'product_variant_id' => $detail['product_variant_id'] ?? null,
                    'total' => $detail['subtotal'] ?? $detail['total'],
                    'price' => $detail['Unit_price'] ?? $detail['price'],
                    'TaxNet' => $detail['tax_percent'] ?? $detail['TaxNet'] ?? 0,
                    'tax_method' => $detail['tax_method'] ?? '1',
                    'discount' => $detail['discount'] ?? 0,
                    'discount_method' => $detail['discount_Method'] ?? $detail['discount_method'] ?? '1',
                ]);
            }

            $deposit = $reservation->deposit;
            if ((float) $reservation->deposit_amount > 0) {
                $depositData = [
                    'client_id' => $reservation->client_id,
                    'amount' => $reservation->deposit_amount,
                    'reservation_total' => $reservation->GrandTotal,
                    'remaining_amount' => $reservation->remaining_amount,
                    'Reglement' => $reservation->deposit_reglement,
                    'status' => ReservationDeposit::STATUS_ACTIVE,
                    'notes' => $request->notes,
                ];

                if ($deposit && $deposit->status === ReservationDeposit::STATUS_ACTIVE) {
                    app(ReservationDepositHistory::class)->change($deposit, 'adjusted', (float) $deposit->amount, (float) $depositData['amount'], Auth::id());
                    $deposit->update($depositData);
                } else {
                    $deposit = ReservationDeposit::create(array_merge($depositData, [
                        'Ref' => app('App\Http\Controllers\ReservationDepositController')->getNumberOrder(),
                        'reservation_id' => $reservation->id,
                        'received_by' => Auth::user()->id,
                        'paid_at' => Carbon::now(),
                    ]));
                    app(ReservationDepositHistory::class)->received($deposit, Auth::id());
                }

                ReservationDepositLog::create([
                    'reservation_deposit_id' => $deposit->id,
                    'user_id' => Auth::user()->id,
                    'action' => 'updated',
                    'notes' => 'Reservation deposit updated ' . $reservation->Ref,
                ]);
            } elseif ($deposit && $deposit->status === ReservationDeposit::STATUS_ACTIVE) {
                app(ReservationDepositHistory::class)->change($deposit, 'adjusted', (float) $deposit->amount, 0, Auth::id());
                $deposit->update([
                    'amount' => 0,
                    'reservation_total' => $reservation->GrandTotal,
                    'remaining_amount' => $reservation->remaining_amount,
                    'notes' => $request->notes,
                ]);
            }
            if ($deposit) {
                app(ReservationDepositCashService::class)->sync($deposit, Auth::id());
            }
        }, 10);

        return response()->json(['success' => true]);
    }

    public function cancel(Request $request, $id)
    {
        $this->authorizeFeatureOr($request, 'reservations_admin', 'delete', Sale::class);

        DB::transaction(function () use ($request, $id) {
            // Same lock order as delivery/refund: reservation first, then its deposit.
            $reservation = Reservation::where('status', Reservation::STATUS_ACTIVE)->lockForUpdate()->findOrFail($id);
            $deposit = $reservation->deposit()->lockForUpdate()->first();
            $reservation->update(['status' => Reservation::STATUS_CANCELED, 'notes' => $request->notes ?: $reservation->notes]);

            // The customer gets the deposit back: mark it refunded so it leaves extra cash.
            if ($deposit && $deposit->status === ReservationDeposit::STATUS_ACTIVE) {
                app(ReservationDepositHistory::class)->change($deposit, 'refunded', (float) $deposit->amount, 0, Auth::id());
                $deposit->update([
                    'status' => ReservationDeposit::STATUS_REFUNDED,
                    'refunded_at' => Carbon::now(),
                    'refunded_by' => Auth::id(),
                    'approved_by' => Auth::id(),
                    'refund_reason' => 'إلغاء الحجز ' . $reservation->Ref,
                ]);
                $reservation->update(['deposit_amount' => 0, 'remaining_amount' => $reservation->GrandTotal]);
                app(ReservationDepositCashService::class)->sync($deposit, Auth::id());
                ReservationDepositLog::create([
                    'reservation_deposit_id' => $deposit->id,
                    'user_id' => Auth::id(),
                    'action' => 'refunded',
                    'notes' => 'إلغاء الحجز ' . $reservation->Ref,
                ]);
            }
        }, 10);

        return response()->json(['success' => true]);
    }

    public function deliver(Request $request, $id, ReservationsService $reservations, RewardsService $rewards)
    {
        $this->authorizeFeatureOr($request, 'reservations_admin', 'create', Sale::class);
        $request->validate([
            'payment_amount' => 'required|numeric|min:0',
            'Reglement' => 'required',
        ]);

        $saleId = DB::transaction(function () use ($request, $id, $reservations, $rewards) {
            $reservation = Reservation::with('details')->lockForUpdate()->findOrFail($id);
            $reservation->setRelation('deposit', $reservation->deposit()->lockForUpdate()->first());
            if ($reservation->status !== Reservation::STATUS_ACTIVE ||
                ($reservation->expires_at && $reservation->expires_at->isPast())) {
                throw ValidationException::withMessages(['reservation' => 'لا يمكن تسليم حجز غير فعال.']);
            }

            foreach ($reservation->details as $detail) {
                $reservations->assertAvailable($reservation->warehouse_id, $detail->toArray(), $reservation->id);
            }

            $sale = Sale::create([
                'is_pos' => 1,
                'notes' => $reservation->notes,
                'date' => Carbon::now(),
                'Ref' => app('App\Http\Controllers\SalesController')->getNumberOrder(),
                'client_id' => $reservation->client_id,
                'warehouse_id' => $reservation->warehouse_id,
                'tax_rate' => $reservation->tax_rate,
                'TaxNet' => $reservation->TaxNet,
                'discount' => $reservation->discount,
                'shipping' => $reservation->shipping,
                'GrandTotal' => $reservation->GrandTotal,
                'type_sale' => Sale::$Sale_TYPE_OFFLINE,
                'statut' => 'completed',
                'user_id' => Auth::user()->id,
                'paid_amount' => min($reservation->GrandTotal, (float) $reservation->deposit_amount + (float) $request->payment_amount),
                'payment_statut' => ((float) $reservation->deposit_amount + (float) $request->payment_amount) >= (float) $reservation->GrandTotal ? 'paid' : 'partial',
            ]);

            foreach ($reservation->details as $detail) {
                SaleDetail::create([
                    'date' => Carbon::now(),
                    'sale_id' => $sale->id,
                    'sale_unit_id' => $detail->sale_unit_id,
                    'quantity' => $detail->quantity,
                    'product_id' => $detail->product_id,
                    'product_variant_id' => $detail->product_variant_id,
                    'total' => $detail->total,
                    'price' => $detail->price,
                    'TaxNet' => $detail->TaxNet,
                    'tax_method' => $detail->tax_method,
                    'discount' => $detail->discount,
                    'discount_method' => $detail->discount_method,
                ]);

                $this->decrementStock($reservation->warehouse_id, $detail);
                addProductQuantityHelper($detail->product_id);
            }

            if ((float) $reservation->deposit_amount > 0) {
                PaymentSale::create([
                    'sale_id' => $sale->id,
                    'Ref' => app('App\Http\Controllers\PaymentSalesController')->getNumberOrder(),
                    'date' => $reservation->date,
                    'Reglement' => 'Reservation Deposit',
                    'montant' => $reservation->deposit_amount,
                    'change' => 0,
                    'notes' => 'Reservation deposit ' . $reservation->Ref,
                    'user_id' => $reservation->user_id,
                ]);

                if ($reservation->deposit && $reservation->deposit->status === ReservationDeposit::STATUS_ACTIVE) {
                    app(ReservationDepositCashService::class)->sync($reservation->deposit, Auth::id());
                    app(ReservationDepositHistory::class)->change($reservation->deposit, 'used', (float) $reservation->deposit->amount, 0, Auth::id(), $sale);
                    $reservation->deposit->update([
                        'status' => ReservationDeposit::STATUS_USED,
                        'used_at' => Carbon::now(),
                        'used_by' => Auth::user()->id,
                    ]);
                    app(ReservationDepositCashService::class)->sync($reservation->deposit, Auth::id(), $sale);

                    ReservationDepositLog::create([
                        'reservation_deposit_id' => $reservation->deposit->id,
                        'user_id' => Auth::user()->id,
                        'action' => 'used',
                        'notes' => 'Used in sale ' . $sale->Ref,
                    ]);
                }
            }

            if ((float) $request->payment_amount > 0) {
                PaymentSale::create([
                    'sale_id' => $sale->id,
                    'Ref' => app('App\Http\Controllers\PaymentSalesController')->getNumberOrder(),
                    'date' => Carbon::now(),
                    'Reglement' => $request->Reglement,
                    'montant' => $request->payment_amount,
                    'change' => $request->change ?: 0,
                    'notes' => $request->notes,
                    'user_id' => Auth::user()->id,
                ]);
            }

            $reservation->update([
                'status' => Reservation::STATUS_DELIVERED,
                'delivered_at' => Carbon::now(),
                'delivered_by' => Auth::user()->id,
                'sale_id' => $sale->id,
            ]);

            $rewards->earnFromSale($sale, Auth::user()->id);

            return $sale->id;
        }, 10);

        return response()->json(['success' => true, 'sale_id' => $saleId]);
    }

    public function getNumberOrder()
    {
        $last = Reservation::where('deleted_at', '=', null)->latest('id')->first();
        $next = $last ? $last->id + 1 : 1;
        return 'RS_' . str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    // The total comes from the saved lines, never from the client's GrandTotal, which went stale when an item was removed.
    private function linesTotal(array $details)
    {
        return round(collect($details)->sum(function ($detail) {
            return (float) ($detail['subtotal'] ?? $detail['total'] ?? 0);
        }), 2);
    }

    private function decrementStock($warehouseId, ReservationDetail $detail)
    {
        $stock = product_warehouse::where('warehouse_id', $warehouseId)
            ->where('product_id', $detail->product_id)
            ->where('deleted_at', '=', null)
            ->when($detail->product_variant_id, function ($query) use ($detail) {
                return $query->where('product_variant_id', $detail->product_variant_id);
            }, function ($query) {
                return $query->whereNull('product_variant_id');
            })
            ->first();

        if (!$stock) {
            throw ValidationException::withMessages(['quantity' => 'المنتج غير موجود في المخزن.']);
        }

        $unit = $detail->sale_unit_id ? Unit::find($detail->sale_unit_id) : null;
        $quantity = $detail->quantity;
        $baseQuantity = $unit && $unit->operator == '/'
            ? $quantity / $unit->operator_value
            : ($unit ? $quantity * $unit->operator_value : $quantity);

        if ($stock->qte < $baseQuantity) {
            throw ValidationException::withMessages(['quantity' => 'الكمية المطلوبة أكبر من كمية المخزون.']);
        }

        $stock->qte -= $baseQuantity;
        $stock->save();
    }

    private function formatReservation(Reservation $reservation, $withDetails = false)
    {
        $status = $reservation->status;
        if ($status === Reservation::STATUS_ACTIVE && $reservation->expires_at) {
            if (Carbon::parse($reservation->expires_at)->isPast()) {
                $status = Reservation::STATUS_EXPIRED;
            } elseif (Carbon::parse($reservation->expires_at)->isToday()) {
                $status = 'ends_today';
            }
        }

        $item = [
            'id' => $reservation->id,
            'Ref' => $reservation->Ref,
            // Local (app timezone) wall time — the default JSON form is UTC ("…T18:50Z"),
            // which showed times 3 hours off and shifted the expiry when a reservation was edited.
            'date' => optional($reservation->date)->format('Y-m-d H:i'),
            'expires_at' => optional($reservation->expires_at)->format('Y-m-d H:i'),
            'status' => $reservation->status,
            'display_status' => $status,
            'client_id' => $reservation->client_id,
            'warehouse_id' => $reservation->warehouse_id,
            'client_name' => optional($reservation->client)->name,
            'client_phone' => optional($reservation->client)->phone,
            'warehouse_name' => optional($reservation->warehouse)->name,
            'user_name' => optional($reservation->user)->username,
            'GrandTotal' => number_format($reservation->GrandTotal, 2, '.', ''),
            'deposit_amount' => number_format($reservation->deposit_amount, 2, '.', ''),
            'deposit_reglement' => $reservation->deposit_reglement,
            'remaining_amount' => number_format($reservation->remaining_amount, 2, '.', ''),
            'tax_rate' => $reservation->tax_rate,
            'TaxNet' => $reservation->TaxNet,
            'discount' => $reservation->discount,
            'shipping' => $reservation->shipping,
            'notes' => $reservation->notes,
        ];

        if ($withDetails) {
            $item['details'] = $reservation->details->map(function ($detail) {
                return [
                    'id' => $detail->id,
                    'product_id' => $detail->product_id,
                    'product_variant_id' => $detail->product_variant_id,
                    'code' => optional($detail->productVariant)->name
                        ? variantCode($detail->productVariant, optional($detail->product)->code)
                        : optional($detail->product)->code,
                    'name' => trim(optional($detail->product)->name . (optional($detail->productVariant)->name ? ' - ' . $detail->productVariant->name : '')),
                    'quantity' => $detail->quantity,
                    'sale_unit_id' => $detail->sale_unit_id,
                    'price' => $detail->price,
                    'Unit_price' => $detail->price,
                    'tax_percent' => $detail->TaxNet,
                    'tax_method' => $detail->tax_method,
                    'discount' => $detail->discount,
                    'discount_Method' => $detail->discount_method,
                    'total' => $detail->total,
                    'subtotal' => $detail->total,
                ];
            });
        }

        return $item;
    }
}
