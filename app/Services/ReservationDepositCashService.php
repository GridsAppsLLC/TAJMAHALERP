<?php

namespace App\Services;

use App\Models\CashAddition;
use App\Models\PaymentSale;
use App\Models\Reservation;
use App\Models\ReservationDeposit;
use App\Models\ReservationDepositLog;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ReservationDepositCashService
{
    /** A standalone or expired, undelivered booking deposit remains available to its customer. */
    public function clientDeposits($clientId)
    {
        return $this->eligibleDeposits($clientId, true);
    }

    private function eligibleDeposits($clientId, bool $includeElapsed)
    {
        return ReservationDeposit::where('client_id', $clientId)
            ->where('status', ReservationDeposit::STATUS_ACTIVE)
            ->where('amount', '>', 0)
            ->where(function ($query) use ($clientId, $includeElapsed) {
                $query->whereNull('reservation_id')
                    ->orWhereHas('reservation', function ($reservation) use ($clientId, $includeElapsed) {
                        $reservation->where('client_id', $clientId)->whereNull('sale_id')
                            ->where(function ($status) use ($includeElapsed) {
                                $status->where('status', Reservation::STATUS_EXPIRED);
                                if ($includeElapsed) {
                                    $status->orWhere(function ($elapsed) {
                                        $elapsed->where('status', Reservation::STATUS_ACTIVE)
                                            ->whereNotNull('expires_at')->where('expires_at', '<=', now());
                                    });
                                }
                            });
                    });
            })
            ->orderBy('id');
    }

    /**
     * Pay a sale from eligible customer deposits; returns the amount covered.
     * Each deposit used leaves extra cash (sync) and becomes a 'Reservation Deposit' payment,
     * so the sale counts in full while the drawer only gains the cash actually handed over.
     */
    public function payFromDeposits(Sale $sale, $actorId): float
    {
        return DB::transaction(function () use ($sale, $actorId) {
            // Match the reservation delivery/refund lock order: reservations before deposits.
            // No cash movement is created merely by expiry, and a delivered booking cannot qualify.
            Reservation::where('client_id', $sale->client_id)
                ->where('status', Reservation::STATUS_ACTIVE)->whereNull('sale_id')
                ->whereNotNull('expires_at')->where('expires_at', '<=', now())
                ->update(['status' => Reservation::STATUS_EXPIRED]);

            return $this->consumeEligibleDeposits($sale, $actorId);
        }, 10);
    }

    private function consumeEligibleDeposits(Sale $sale, $actorId): float
    {
        $due = round((float) $sale->GrandTotal - (float) $sale->paid_amount, 2);
        $paid = 0;

        foreach ($this->eligibleDeposits($sale->client_id, false)->lockForUpdate()->get() as $deposit) {
            if ($due <= 0) {
                break;
            }
            // Ensure a legacy receipt is posted before any consumption or split.
            $this->sync($deposit, $actorId);
            $use = min((float) $deposit->amount, $due);
            $before = (float) $deposit->amount;
            app(ReservationDepositHistory::class)->change($deposit, 'used', $before, round($before - $use, 2), $actorId, $sale);

            // A deposit larger than the invoice: the rest stays as a new active deposit
            // with the same receipt date/cashier, so the received totals do not change.
            if ($use < (float) $deposit->amount) {
                $rest = $deposit->replicate();
                $rest->root_deposit_id = $deposit->root_deposit_id ?: $deposit->id;
                $rest->Ref = app('App\Http\Controllers\ReservationDepositController')->getNumberOrder();
                $rest->amount = round($deposit->amount - $use, 2);
                $rest->notes = 'باقي العربون ' . $deposit->Ref;
                $rest->save();
                $deposit->update(['amount' => $use]);
                // Splitting is only a balance allocation, not a new cash receipt.
                // sync() reconciles the whole deposit family in one movement below.
            }

            $deposit->update([
                'status' => ReservationDeposit::STATUS_USED,
                'used_at' => now(),
                'used_by' => $actorId,
            ]);
            $this->sync($deposit, $actorId, $sale);

            PaymentSale::create([
                'sale_id' => $sale->id,
                'Ref' => app('App\Http\Controllers\PaymentSalesController')->getNumberOrder(),
                'date' => now(),
                'Reglement' => 'Reservation Deposit',
                'montant' => $use,
                'change' => 0,
                'notes' => 'عربون ' . $deposit->Ref,
                'user_id' => $actorId,
            ]);
            ReservationDepositLog::create([
                'reservation_deposit_id' => $deposit->id,
                'user_id' => $actorId,
                'action' => 'used',
                'notes' => 'Used in sale ' . $sale->Ref,
            ]);

            $due = round($due - $use, 2);
            $paid += $use;
        }

        return round($paid, 2);
    }

    /** Keep the extra-cash balance equal to the deposit still held for the customer. */
    public function sync(ReservationDeposit $deposit, $actorId = null, $sale = null): void
    {
        DB::transaction(function () use ($deposit, $actorId, $sale) {
            $deposit = ReservationDeposit::lockForUpdate()->findOrFail($deposit->id);
            // A MySQL transaction may already have a repeatable-read snapshot from POS.
            // Read the locked, current movement rows rather than a stale aggregate.
            // A partial use creates a remainder row. Reconcile the entire family so
            // only the amount actually spent is deducted from the acting cashier.
            // The original linking migration calls sync before the family column exists.
            $rootId = $deposit->root_deposit_id ?: $deposit->id;
            $family = ReservationDeposit::whereKey($deposit->id);
            if (Schema::hasColumn('reservation_deposits', 'root_deposit_id')) {
                $family = ReservationDeposit::where(function ($query) use ($rootId) {
                    $query->where('id', $rootId)->orWhere('root_deposit_id', $rootId);
                });
            }
            $family = $family->orderBy('id')->lockForUpdate()->get();
            $movements = CashAddition::withTrashed()->whereIn('reservation_deposit_id', $family->pluck('id'))
                ->orderBy('id')->lockForUpdate()->get();
            $balance = $movements->filter(function ($movement) {
                return !$movement->trashed() && $movement->status === CashAddition::STATUS_ACTIVE;
            })->sum(function ($movement) {
                return $movement->type === CashAddition::TYPE_DEDUCTION ? -$movement->amount : $movement->amount;
            });
            $target = $family->where('status', ReservationDeposit::STATUS_ACTIVE)->sum('amount');
            $difference = round($target - (float) $balance, 2);
            if ($difference == 0) {
                return;
            }

            $sequence = $movements->where('reservation_deposit_id', $deposit->id)->count() + 1;
            $initialReceipt = $movements->isEmpty() && $difference > 0;
            $cashierId = $initialReceipt ? $deposit->received_by : ($actorId ?: (
                $deposit->status === ReservationDeposit::STATUS_USED ? $deposit->used_by :
                    ($deposit->status === ReservationDeposit::STATUS_REFUNDED ? $deposit->refunded_by : null)
            ));
            if (!$cashierId) {
                throw ValidationException::withMessages(['deposit' => 'Cash movement requires a known cashier.']);
            }
            $reason = 'تعديل عربون الحجز';
            $date = now();
            if ($initialReceipt) {
                $reason = 'استلام عربون الحجز';
                $date = $deposit->paid_at ?: now();
            } elseif ($deposit->status === ReservationDeposit::STATUS_USED) {
                $reason = 'تسوية عربون الحجز عند التسليم';
                $date = $deposit->used_at ?: now();
            } elseif ($deposit->status === ReservationDeposit::STATUS_REFUNDED) {
                $reason = 'إرجاع عربون الحجز';
                $date = $deposit->refunded_at ?: now();
            }

            CashAddition::create([
                'Ref' => 'DepositCash_' . $deposit->id . '_' . $sequence,
                'reservation_deposit_id' => $deposit->id,
                'date' => $date,
                'type' => $difference > 0 ? CashAddition::TYPE_ADDITION : CashAddition::TYPE_DEDUCTION,
                'user_id' => $cashierId,
                'created_by' => $actorId ?: $cashierId,
                'sale_id' => $sale ? $sale->id : null,
                'sale_ref' => $sale ? $sale->Ref : null,
                'order_number' => optional($deposit->reservation)->Ref ?: $deposit->Ref,
                'amount' => abs($difference),
                'reason' => $reason,
                'status' => CashAddition::STATUS_ACTIVE,
                'notes' => $deposit->Ref,
            ]);
        });
    }
}
