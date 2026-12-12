<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AuditDepositCashiers extends Command
{
    protected $signature = 'deposits:audit-cashiers';
    protected $description = 'Read-only audit of deposit cash and payment cashier attribution';

    public function handle(): int
    {
        $count = 0;
        $this->line('cash_id,deposit_id,sale_id,date,type,amount,posted_user,actor_candidate,classification');
        DB::table('cash_additions as m')
            ->join('reservation_deposits as d', 'd.id', '=', 'm.reservation_deposit_id')
            ->whereNull('m.deleted_at')->where('m.status', 'active')
            ->select('m.id', 'm.reservation_deposit_id', 'm.sale_id', 'm.date', 'm.type',
                'm.amount', 'm.user_id', 'm.created_by', 'm.reason', 'd.amount as deposit_amount',
                'd.received_by', 'd.used_by', 'd.refunded_by', 'd.root_deposit_id', 'd.notes')
            ->chunkById(500, function ($rows) use (&$count) {
                foreach ($rows as $row) {
                    $actor = $row->created_by;
                    $kind = null;
                    if ($row->type === 'deduction' && $row->sale_id && $row->used_by) {
                        $actor = $row->used_by;
                        if ((float) $row->amount > (float) $row->deposit_amount + 0.001) {
                            $kind = 'legacy_split_review';
                        } elseif ((int) $row->user_id !== (int) $actor) {
                            $kind = (int) $row->created_by === (int) $actor
                                && abs((float) $row->amount - (float) $row->deposit_amount) < 0.001
                                ? 'used_actor_mismatch' : 'used_manual_review';
                        }
                    } elseif ($row->type === 'deduction' && $row->reason === 'إرجاع عربون الحجز' && $row->refunded_by) {
                        $actor = $row->refunded_by;
                        if ((int) $row->user_id !== (int) $actor) {
                            $kind = (int) $row->created_by === (int) $actor
                                && abs((float) $row->amount - (float) $row->deposit_amount) < 0.001
                                ? 'refund_actor_mismatch' : 'refund_manual_review';
                        }
                    } elseif ($row->type === 'addition' && $row->reason === 'استلام عربون الحجز') {
                        // A historical remainder credit is not a new receipt.
                        if ($row->root_deposit_id || strpos((string) $row->notes, 'باقي العربون ') === 0) {
                            $kind = 'legacy_split_credit_review';
                        } elseif ((int) $row->user_id !== (int) $row->received_by) {
                            $actor = $row->received_by;
                            $kind = 'receipt_manual_review';
                        }
                    }
                    if (!$kind && (int) $row->user_id !== (int) $row->created_by
                        && $row->reason !== 'استلام عربون الحجز') {
                        $kind = 'movement_manual_review';
                    }
                    if (!$kind) {
                        continue;
                    }
                    $this->line(implode(',', [$row->id, $row->reservation_deposit_id, $row->sale_id,
                        $row->date, $row->type, $row->amount, $row->user_id, $actor, $kind]));
                    $count++;
                }
            }, 'm.id', 'id');

        $this->line('cash_review_rows=' . $count);
        $payments = 0;
        $this->line('payment_id,sale_id,date,amount,posted_user,sale_user_candidate,classification');
        DB::table('payment_sales as p')->join('sales as s', 's.id', '=', 'p.sale_id')
            ->whereNull('p.deleted_at')->whereNull('s.deleted_at')
            ->where('p.Reglement', 'Reservation Deposit')->whereColumn('p.user_id', '<>', 's.user_id')
            ->select('p.id', 'p.sale_id', 'p.date', 'p.montant', 'p.user_id', 's.user_id as sale_user')
            ->chunkById(500, function ($rows) use (&$payments) {
                foreach ($rows as $row) {
                    $this->line(implode(',', [$row->id, $row->sale_id, $row->date, $row->montant,
                        $row->user_id, $row->sale_user, 'payment_manual_review']));
                    $payments++;
                }
            }, 'p.id', 'id');
        $this->line('payment_review_rows=' . $payments);
        $this->info('Read-only audit; no financial rows modified. Candidates require reconciliation.');
        return 0;
    }
}
