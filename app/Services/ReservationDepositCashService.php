<?php

namespace App\Services;

use App\Models\CashAddition;
use App\Models\PaymentSale;
use App\Models\ReservationDeposit;
use App\Models\ReservationDepositLog;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;

class ReservationDepositCashService
{
    /** Active deposits a customer paid without a booking: the balance POS can spend. */
    public function clientDeposits($clientId)
    {
        return ReservationDeposit::where('client_id', $clientId)
            ->whereNull('reservation_id')
            ->where('status', ReservationDeposit::STATUS_ACTIVE)
            ->orderBy('id');
    }

    /**
     * Pay a sale from the customer's standalone deposits; returns the amount covered.
     * Each deposit used leaves extra cash (sync) and becomes a 'Reservation Deposit' payment,
     * so the sale counts in full while the drawer only gains the cash actually handed over.
     */
    public function payFromDeposits(Sale $sale, $actorId): float
    {
        return DB::transaction(function () use ($sale, $actorId) {
            return $this->consumeEligibleDeposits($sale, $actorId);
        }, 10);
    }

    private function consumeEligibleDeposits(Sale $sale, $actorId): float
    {
        $due = round((float) $sale->GrandTotal - (float) $sale->paid_amount, 2);
        $paid = 0;

        foreach ($this->clientDeposits($sale->client_id)->lockForUpdate()->get() as $deposit) {
            if ($due <= 0) {
                break;
            }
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
                $this->sync($rest, $actorId);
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
                'user_id' => $deposit->received_by,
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
            $movements = CashAddition::where('reservation_deposit_id', $deposit->id);
            $balance = (clone $movements)->where('status', CashAddition::STATUS_ACTIVE)
                ->selectRaw("COALESCE(SUM(CASE WHEN type = 'deduction' THEN -amount ELSE amount END), 0) as balance")
                ->value('balance');
            $target = $deposit->status === ReservationDeposit::STATUS_ACTIVE ? $deposit->amount : 0;
            $difference = round($target - (float) $balance, 2);
            if ($difference == 0) {
                return;
            }

            $sequence = (clone $movements)->withTrashed()->count() + 1;
            $reason = 'تعديل عربون الحجز';
            $date = now();
            if ($sequence === 1 && $difference > 0) {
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
                'user_id' => $deposit->received_by,
                'created_by' => $actorId ?: $deposit->received_by,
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
