<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Moves existing purchase accounts onto the new employee list:
 *  - one employee per distinct (trimmed) name; their code is the one used on their newest account,
 *  - every account of that name becomes one of the employee's cycles,
 *  - if an employee has several open cycles, their items are merged into the newest one and the
 *    emptied cycles are soft-deleted (an employee may only have one open cycle).
 * Only touches accounts not linked yet, so it is safe to re-run.
 */
class LinkEmployeePurchaseAccountsToEmployees extends Migration
{
    public function up()
    {
        DB::transaction(function () {
            $accounts = DB::table('employee_purchase_accounts')
                ->whereNull('deleted_at')
                ->whereNull('employee_id')
                ->orderByDesc('id')
                ->get();

            $now = Carbon::now();
            foreach ($accounts->groupBy(function ($account) {
                return trim(preg_replace('/\s+/u', ' ', $account->employee_name));
            }) as $name => $group) {
                $employeeId = DB::table('purchase_employees')->whereNull('deleted_at')->where('name', $name)->value('id');
                if (!$employeeId) {
                    $code = optional($group->first(function ($account) {
                        return $account->employee_code !== null && trim($account->employee_code) !== '';
                    }))->employee_code;
                    $employeeId = DB::table('purchase_employees')->insertGetId([
                        'name' => $name,
                        'code' => $code !== null ? trim($code) : null,
                        'is_active' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                // One name and one code across all her cycles, not whatever was typed each time.
                $employee = DB::table('purchase_employees')->where('id', $employeeId)->first();
                DB::table('employee_purchase_accounts')
                    ->whereIn('id', $group->pluck('id'))
                    ->update([
                        'employee_id' => $employeeId,
                        'employee_name' => $employee->name,
                        'employee_code' => $employee->code,
                    ]);

                $this->mergeOpenCycles($employeeId, $now);
            }
        });
    }

    private function mergeOpenCycles($employeeId, $now)
    {
        $open = DB::table('employee_purchase_accounts')
            ->whereNull('deleted_at')
            ->where('employee_id', $employeeId)
            ->where('status', 'open')
            ->orderByDesc('id')
            ->get();
        if ($open->count() < 2) {
            return;
        }

        $target = $open->first();
        $others = $open->slice(1)->pluck('id');

        DB::table('employee_purchase_details')
            ->whereIn('employee_purchase_account_id', $others)
            ->update(['employee_purchase_account_id' => $target->id]);

        $held = DB::table('employee_purchase_details')
            ->where('employee_purchase_account_id', $target->id)
            ->where('status', 'held')
            ->get();
        $subtotal = $held->sum(function ($detail) {
            return $detail->quantity * $detail->price;
        });
        $discount = $held->sum('discount');
        $grandTotal = max(0, $subtotal - $discount);
        $deducted = $open->sum('salary_deducted_amount');

        DB::table('employee_purchase_accounts')->where('id', $target->id)->update([
            'subtotal' => $subtotal,
            'discount_total' => $discount,
            'GrandTotal' => $grandTotal,
            'salary_deducted_amount' => $deducted,
            'salary_remaining_amount' => max(0, $grandTotal - $deducted),
            'salary_payment_status' => $deducted >= $grandTotal && $grandTotal > 0 ? 'paid' : ($deducted > 0 ? 'partial' : 'pending'),
            'updated_at' => $now,
        ]);

        DB::table('employee_purchase_accounts')->whereIn('id', $others)->update([
            'deleted_at' => $now,
            'notes' => DB::raw("CONCAT(COALESCE(notes, ''), ' [merged into " . addslashes($target->Ref) . "]')"),
        ]);

        DB::table('employee_purchase_audits')->insert([
            'employee_purchase_account_id' => $target->id,
            'employee_purchase_detail_id' => null,
            'user_id' => 0, // done by this migration, not a user
            'action' => 'cycles_merged',
            'old_value' => json_encode(['merged_account_ids' => $others->values()], JSON_UNESCAPED_UNICODE),
            'new_value' => json_encode(['GrandTotal' => $grandTotal], JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down()
    {
        // Data migration: merged cycles stay merged (their soft-deleted rows keep the history).
        DB::table('employee_purchase_accounts')->update(['employee_id' => null]);
    }
}
