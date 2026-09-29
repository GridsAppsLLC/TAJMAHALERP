<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class BackfillReservationDeposits extends Migration
{
    public function up()
    {
        $reservations = DB::table('reservations')
            ->whereNull('deleted_at')
            ->where('deposit_amount', '>', 0)
            ->orderBy('id')
            ->get();

        foreach ($reservations as $reservation) {
            $exists = DB::table('reservation_deposits')
                ->where('reservation_id', $reservation->id)
                ->whereNull('deleted_at')
                ->exists();

            if ($exists) {
                continue;
            }

            $last = DB::table('reservation_deposits')->latest('id')->first();
            $ref = 'DEP_' . str_pad($last ? $last->id + 1 : 1, 4, '0', STR_PAD_LEFT);
            $now = now();
            $status = $reservation->status === 'delivered' ? 'used' : ($reservation->status === 'canceled' ? 'canceled' : 'active');

            $depositId = DB::table('reservation_deposits')->insertGetId([
                'Ref' => $ref,
                'reservation_id' => $reservation->id,
                'client_id' => $reservation->client_id,
                'received_by' => $reservation->user_id,
                'amount' => $reservation->deposit_amount,
                'reservation_total' => $reservation->GrandTotal,
                'remaining_amount' => $reservation->remaining_amount,
                'Reglement' => $reservation->deposit_reglement,
                'status' => $status,
                'paid_at' => $reservation->date ?: $now,
                'used_at' => $reservation->delivered_at,
                'used_by' => $reservation->delivered_by,
                'notes' => $reservation->notes,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('reservation_deposit_logs')->insert([
                'reservation_deposit_id' => $depositId,
                'user_id' => $reservation->user_id,
                'action' => 'backfilled',
                'notes' => 'Created from existing reservation ' . $reservation->Ref,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($reservation->sale_id) {
                DB::table('payment_sales')
                    ->where('sale_id', $reservation->sale_id)
                    ->where('notes', 'Reservation deposit ' . $reservation->Ref)
                    ->update(['Reglement' => 'Reservation Deposit']);
            }
        }
    }

    public function down()
    {
        DB::table('reservation_deposit_logs')->where('action', 'backfilled')->delete();
    }
}
