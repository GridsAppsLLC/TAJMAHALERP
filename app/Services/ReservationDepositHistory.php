<?php

namespace App\Services;

use App\Models\ReservationDeposit;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Append-only deposit balance history. Call inside the same transaction that
 * changes the locked deposit. Never reconstruct historical amounts from notes.
 */
class ReservationDepositHistory
{
    public function received(ReservationDeposit $deposit, $actor): void
    {
        $this->append($deposit, 'received', (float) $deposit->amount, (float) $deposit->amount, $actor);
    }

    public function change(ReservationDeposit $deposit, string $action, float $before, float $after, $actor, ?Sale $sale = null): void
    {
        $before = round($before, 2);
        $after = round($after, 2);
        $root = $deposit->root_deposit_id ?: $deposit->id;
        $last = DB::table('reservation_deposit_events')->where('root_deposit_id', $root)->orderByDesc('id')->lockForUpdate()->first();
        if (!$last) {
            // Existing rows may already have been split/edited. Opening is not a receipt.
            $this->append($deposit, 'opening', $before, $before, $actor);
        } elseif (round((float) $last->balance_after, 2) !== $before) {
            throw ValidationException::withMessages(['deposit' => 'Deposit history balance mismatch; reconcile before changing this deposit.']);
        }
        if ($before !== $after || $action !== 'adjusted') {
            $this->append($deposit, $action, round($after - $before, 2), $after, $actor, $sale);
        }
    }

    private function append(ReservationDeposit $deposit, string $action, float $amount, float $balance, $actor, ?Sale $sale = null): void
    {
        DB::table('reservation_deposit_events')->insert([
            'root_deposit_id' => $deposit->root_deposit_id ?: $deposit->id,
            'deposit_id' => $deposit->id,
            'action' => $action,
            'amount' => round($amount, 2),
            'balance_after' => round($balance, 2),
            'actor_id' => $actor,
            'sale_id' => $sale ? $sale->id : null,
            'sale_ref' => $sale ? $sale->Ref : null,
            'created_at' => now(),
        ]);
    }

    public function history(ReservationDeposit $deposit): array
    {
        $root = $deposit->root_deposit_id ?: $deposit->id;
        $original = ReservationDeposit::withTrashed()->find($root);
        $events = DB::table('reservation_deposit_events as e')
            ->leftJoin('users as u', 'u.id', '=', 'e.actor_id')
            ->where('e.root_deposit_id', $root)
            ->orderBy('e.id')
            ->get(['e.id', 'e.action', 'e.amount', 'e.balance_after', 'e.sale_ref', 'e.created_at', 'u.username as actor']);
        $first = $events->first();
        $complete = $first && $first->action === 'received';
        // The original receipt is only known when it was recorded at creation.
        return [
            'root_ref' => optional($original)->Ref ?: $deposit->Ref,
            'history_complete' => (bool) $complete,
            'original_amount' => $complete ? number_format($first->amount, 2, '.', '') : null,
            'history_balance' => number_format($events->isNotEmpty() ? $events->last()->balance_after :
                ($deposit->status === ReservationDeposit::STATUS_ACTIVE ? $deposit->amount : 0), 2, '.', ''),
            'history_events' => $events->map(function ($event) {
                $event->amount = number_format($event->amount, 2, '.', '');
                $event->balance_after = number_format($event->balance_after, 2, '.', '');
                return $event;
            })->values(),
        ];
    }
}
