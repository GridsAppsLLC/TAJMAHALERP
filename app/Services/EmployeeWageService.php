<?php

namespace App\Services;

use App\Models\EmployeeWageAccount;
use App\Models\EmployeeWageCycle;
use App\Models\EmployeeWageEntry;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

// Wage ledger bookkeeping shared by the wages screen and the screens that post to it (shipping).
class EmployeeWageService
{
    public function currentCycle(EmployeeWageAccount $account, $lock = false)
    {
        $query = $account->cycles()->where('status', EmployeeWageCycle::STATUS_OPEN);
        if ($lock) {
            $query->lockForUpdate();
        }
        $cycle = $query->first();
        if ($cycle) {
            return $cycle;
        }
        return EmployeeWageCycle::create([
            'Ref' => $this->getCycleNumber(),
            'employee_wage_account_id' => $account->id,
            'status' => EmployeeWageCycle::STATUS_OPEN,
            'started_at' => Carbon::now(),
        ]);
    }

    // Each currency keeps its own running balance; the cycle's amount columns are the shekel totals,
    // and currency_totals holds the net of every currency.
    public function recalculateCycle(EmployeeWageCycle $cycle)
    {
        $balances = [];
        $entries = $cycle->entries()->orderBy('date')->orderBy('id')->get();
        foreach ($entries as $entry) {
            $currency = $entry->currency ?: EmployeeWageEntry::CURRENCY_ILS;
            $balances[$currency] = ($balances[$currency] ?? 0) + $entry->signed_amount;
            $entry->update(['balance_after' => $balances[$currency]]);
        }

        $totals = $this->totals($entries);
        $cycle->update([
            'total_commissions' => $totals['total_commissions'],
            'total_bonuses' => $totals['total_bonuses'],
            'total_additions' => $totals['total_additions'],
            'net_total' => $totals['net_total'],
            'currency_totals' => $totals['by_currency'],
        ]);
    }

    // Shekel totals by type, plus the net of each currency
    public function totals($entries)
    {
        $ils = $entries->filter(function ($entry) {
            return ($entry->currency ?: EmployeeWageEntry::CURRENCY_ILS) === EmployeeWageEntry::CURRENCY_ILS;
        });

        $byCurrency = [];
        foreach ($entries as $entry) {
            $currency = $entry->currency ?: EmployeeWageEntry::CURRENCY_ILS;
            $byCurrency[$currency] = round(($byCurrency[$currency] ?? 0) + $entry->signed_amount, 2);
        }

        return [
            'total_commissions' => $ils->where('type', EmployeeWageEntry::TYPE_COMMISSION)->sum('signed_amount'),
            'total_bonuses' => $ils->where('type', EmployeeWageEntry::TYPE_BONUS)->sum('signed_amount'),
            'total_additions' => $ils->whereNotIn('type', [
                EmployeeWageEntry::TYPE_COMMISSION,
                EmployeeWageEntry::TYPE_BONUS,
                EmployeeWageEntry::TYPE_REVERSAL,
            ])->sum('signed_amount'),
            'net_total' => $ils->sum('signed_amount'),
            'by_currency' => $byCurrency,
        ];
    }

    // A fixed amount added to the account's open cycle
    public function postFixed(EmployeeWageAccount $account, $date, $amount, $notes, $currency = EmployeeWageEntry::CURRENCY_ILS, $type = EmployeeWageEntry::TYPE_OTHER)
    {
        $cycle = $this->currentCycle($account, true);
        $entry = EmployeeWageEntry::create([
            'Ref' => $this->getEntryNumber(),
            'employee_wage_account_id' => $account->id,
            'employee_wage_cycle_id' => $cycle->id,
            'date' => Carbon::parse($date)->toDateString(),
            'type' => $type,
            'calculation_method' => EmployeeWageEntry::METHOD_FIXED,
            'base_amount' => 0,
            'amount' => $amount,
            'signed_amount' => $amount,
            'currency' => $currency,
            'notes' => $notes,
            'created_by' => Auth::id(),
        ]);

        $this->recalculateCycle($cycle);
        return $entry;
    }

    // Cancels an entry in the account's open cycle, so an already settled (closed) cycle keeps its totals
    public function reverseIntoOpenCycle(EmployeeWageEntry $original, $reason)
    {
        if (EmployeeWageEntry::where('reversal_of_id', $original->id)->exists()) {
            return null;
        }

        $cycle = $this->currentCycle($original->account, true);
        $entry = EmployeeWageEntry::create([
            'Ref' => $this->getEntryNumber(),
            'employee_wage_account_id' => $original->employee_wage_account_id,
            'employee_wage_cycle_id' => $cycle->id,
            'date' => Carbon::now()->toDateString(),
            'type' => EmployeeWageEntry::TYPE_REVERSAL,
            'calculation_method' => EmployeeWageEntry::METHOD_FIXED,
            'base_amount' => 0,
            'amount' => abs($original->signed_amount),
            'signed_amount' => -1 * $original->signed_amount,
            'currency' => $original->currency,
            'notes' => 'عكس حركة ' . $original->Ref,
            'created_by' => Auth::id(),
            'reversal_of_id' => $original->id,
            'reversal_reason' => $reason,
        ]);

        $this->recalculateCycle($cycle);
        return $entry;
    }

    // Keeps a shipment's fee on the named worker's wage account: reposted only when the worker or the
    // amount changed, the old entry reversed (never edited). Returns the entry id to store on the shipment.
    public function syncShipmentFee($entryId, $workerName, $amount, $currency, $date, $notes, $reason)
    {
        $amount = round((float) $amount, 2);
        $name = trim((string) $workerName);
        $account = $name === '' ? null : EmployeeWageAccount::where('employee_name', $name)
            ->where('status', EmployeeWageAccount::STATUS_ACTIVE)
            ->first();

        $current = $entryId ? EmployeeWageEntry::find($entryId) : null;
        if ($current && $account && $amount > 0
            && $current->employee_wage_account_id === $account->id
            && $current->currency === $currency
            && abs($current->amount - $amount) < 0.005) {
            return $current->id;
        }

        if ($current) {
            $this->reverseIntoOpenCycle($current, $reason);
        }

        return $account && $amount > 0
            ? $this->postFixed($account, $date, $amount, $notes, $currency)->id
            : null;
    }

    public function reverseShipmentFee($entryId, $reason)
    {
        $current = $entryId ? EmployeeWageEntry::find($entryId) : null;
        if ($current) {
            $this->reverseIntoOpenCycle($current, $reason);
        }
    }

    public function getCycleNumber()
    {
        $last = EmployeeWageCycle::latest('id')->first();
        return 'EWC_' . str_pad($last ? $last->id + 1 : 1, 4, '0', STR_PAD_LEFT);
    }

    public function getEntryNumber()
    {
        $last = EmployeeWageEntry::latest('id')->first();
        return 'EWE_' . str_pad($last ? $last->id + 1 : 1, 4, '0', STR_PAD_LEFT);
    }
}
