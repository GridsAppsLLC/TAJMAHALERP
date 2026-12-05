<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\EmployeePurchaseAccount;
use App\Models\PurchaseEmployee;
use App\Models\Sale;
use App\Services\EmployeePurchaseClientService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RepairEmployeePurchaseSales extends Command
{
    protected $signature = 'employee-purchases:repair-sales {--dry-run : Report only (default)} {--apply : Repair explicitly selected references} {--ref=* : Employee purchase reference}';
    protected $description = 'Audit or repair employee sale customer mapping without touching stock or payments';

    public function handle(EmployeePurchaseClientService $mapping)
    {
        $apply = $this->option('apply');
        $refs = $this->option('ref');
        if ($apply && ($this->option('dry-run') || !$refs)) {
            $this->error('Apply requires explicit --ref values and cannot be combined with --dry-run.');
            return 1;
        }
        $failed = false;
        $query = EmployeePurchaseAccount::where('status', EmployeePurchaseAccount::STATUS_APPROVED);
        if ($refs) {
            $query->whereIn('Ref', $refs);
            $found = (clone $query)->pluck('Ref')->all();
            if (array_diff($refs, $found)) {
                $this->error('One or more selected references are missing or not approved.');
                return 1;
            }
        }
        $query->chunkById(100, function ($accounts) use ($apply, $mapping, &$failed) {
            foreach ($accounts as $candidate) {
                try {
                    $result = DB::transaction(function () use ($candidate, $apply, $mapping) {
                        $account = EmployeePurchaseAccount::lockForUpdate()->findOrFail($candidate->id);
                        $sale = $account->sale_id ? Sale::lockForUpdate()->find($account->sale_id) : null;
                        if ($account->status !== EmployeePurchaseAccount::STATUS_APPROVED || !$sale || $sale->deleted_at !== null) {
                            return 'SKIP: missing/deleted sale or unapproved account';
                        }
                        $employee = PurchaseEmployee::withTrashed()->lockForUpdate()->find($account->employee_id);
                        if (!$employee || $sale->notes !== 'مشتريات موظفة ' . $account->Ref ||
                            EmployeePurchaseAccount::withTrashed()->where('sale_id', $sale->id)->count() !== 1) {
                            return 'SKIP: ambiguous source or employee';
                        }
                        $client = Client::find($sale->client_id);
                        if ($employee->client_id !== null && (int) $employee->client_id === (int) $sale->client_id &&
                            $client && $client->deleted_at === null) {
                            return 'OK: already mapped';
                        }
                        if ($sale->statut !== 'completed' || (int) $sale->warehouse_id !== (int) $account->warehouse_id ||
                            abs($sale->GrandTotal - $account->GrandTotal) > 0.005 || $sale->paid_amount != 0 ||
                            $sale->payment_statut !== 'unpaid' ||
                            DB::table('payment_sales')->where('sale_id', $sale->id)->exists() ||
                            DB::table('reward_point_transactions')->where('sale_id', $sale->id)->exists() ||
                            // Legacy returns are customer-linked, not reliably sale-linked. Be conservative.
                            DB::table('sale_returns')->where('client_id', $sale->client_id)->exists()) {
                            return 'SKIP: financial activity, returns or sale mismatch';
                        }
                        $key = function ($row) {
                            return json_encode([(int) $row->product_id, (int) $row->product_variant_id,
                                (int) $row->sale_unit_id, round((float) $row->quantity, 6),
                                round((float) $row->price, 4), round((float) $row->discount, 4), round((float) $row->total, 4)]);
                        };
                        $expected = DB::table('employee_purchase_details')->where('employee_purchase_account_id', $account->id)
                            ->whereNull('deleted_at')->where('status', 'held')->get()->map($key)->sort()->values()->all();
                        $actual = DB::table('sale_details')->where('sale_id', $sale->id)->get()->map($key)->sort()->values()->all();
                        if (!$expected || $expected !== $actual) {
                            return 'SKIP: sale line mismatch';
                        }
                        if ($employee->client_id !== null && !Client::whereNull('deleted_at')->whereKey($employee->client_id)->exists()) {
                            return 'SKIP: mapped customer unavailable';
                        }
                        if (!$apply) {
                            return 'DRY RUN: eligible for isolated customer remapping; old client_id=' . $sale->client_id;
                        }
                        $oldId = $sale->client_id;
                        $mapped = $mapping->resolve($account, true);
                        $sale->client_id = $mapped->id;
                        $sale->save();
                        DB::table('employee_purchase_audits')->insert([
                            'employee_purchase_account_id' => $account->id,
                            'employee_purchase_detail_id' => null,
                            'user_id' => 0,
                            'action' => 'sale_client_repaired',
                            'old_value' => json_encode(['sale_id' => $sale->id, 'client_id' => $oldId]),
                            'new_value' => json_encode(['sale_id' => $sale->id, 'client_id' => $mapped->id]),
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                        return 'REPAIRED: client_id ' . $oldId . ' -> ' . $mapped->id;
                    }, 10);
                    $this->line($candidate->Ref . ': ' . $result);
                    if ($apply && strpos($result, 'SKIP:') === 0) {
                        $failed = true;
                    }
                } catch (\Throwable $e) {
                    report($e);
                    $this->error($candidate->Ref . ': repair check failed; see application log.');
                    $failed = true;
                }
            }
        });
        return $failed ? 1 : 0;
    }
}
