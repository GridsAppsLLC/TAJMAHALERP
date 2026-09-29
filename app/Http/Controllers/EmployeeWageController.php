<?php

namespace App\Http\Controllers;

use App\Models\EmployeeWageAccount;
use App\Models\EmployeeWageCycle;
use App\Models\EmployeeWageEntry;
use App\Models\User;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class EmployeeWageController extends BaseController
{
    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        $accounts = EmployeeWageAccount::with('creator')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->search);
                return $query->where(function ($query) use ($search) {
                    $query->where('employee_name', 'LIKE', "%{$search}%")
                        ->orWhere('Ref', 'LIKE', "%{$search}%")
                        ->orWhere('notes', 'LIKE', "%{$search}%");
                });
            })
            ->orderBy('employee_name')
            ->get()
            ->map(function ($account) {
                $cycle = $this->currentCycle($account);
                $this->recalculateCycle($cycle);
                return $this->formatAccount($account, $cycle);
            });

        return response()->json([
            'accounts' => $accounts,
            'employees' => [],
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin($request);
        $request->validate([
            'employee_name' => 'required_without:employee_id|nullable|string|max:192',
            'employee_id' => 'nullable|integer',
            'account_type' => 'required|in:percentage,fixed,mixed',
            'default_rate' => 'nullable|numeric|min:0',
            'default_wage' => 'nullable|numeric|min:0',
        ]);

        [$employeeId, $name] = $this->resolveEmployee($request);

        $account = DB::transaction(function () use ($request, $employeeId, $name) {
            $account = EmployeeWageAccount::create([
                'Ref' => $this->getAccountNumber(),
                'employee_id' => $employeeId,
                'employee_name' => $name,
                'account_type' => $request->account_type,
                'default_rate' => $request->default_rate,
                'default_wage' => $request->default_wage,
                'notes' => $request->notes,
                'created_by' => Auth::id(),
            ]);

            $this->currentCycle($account);
            return $account;
        }, 10);

        return response()->json(['success' => true, 'id' => $account->id]);
    }

    /**
     * يحدّد الموظف واسمه: عند اختيار موظف من القائمة (employee_id) يُشتق الاسم
     * من حساب المستخدم (username ثم الاسم الكامل)، وإلا يُعتمد الاسم اليدوي.
     *
     * @return array{0: int|null, 1: string}
     */
    private function resolveEmployee(Request $request)
    {
        $name = trim((string) $request->employee_name);

        if ($request->filled('employee_id')) {
            $employee = User::find((int) $request->employee_id);
            if (!$employee) {
                throw ValidationException::withMessages(['employee_id' => 'الموظف المحدد غير موجود.']);
            }

            $derived = trim((string) $employee->username);
            if ($derived === '') {
                $derived = trim($employee->firstname . ' ' . $employee->lastname);
            }

            return [$employee->id, $derived];
        }

        if ($name === '') {
            throw ValidationException::withMessages(['employee_name' => 'اسم الموظف مطلوب.']);
        }

        return [null, $name];
    }

    public function show(Request $request, $id)
    {
        $this->authorizeAdmin($request);

        $account = EmployeeWageAccount::with('creator')->findOrFail($id);
        $cycle = $request->filled('cycle_id')
            ? EmployeeWageCycle::where('employee_wage_account_id', $account->id)->findOrFail($request->cycle_id)
            : $this->currentCycle($account);

        $this->recalculateCycle($cycle);
        $entries = $this->filteredEntries($request, $cycle)
            ->with('creator')
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        return response()->json([
            'account' => $this->formatAccount($account, $cycle),
            'cycle' => $this->formatCycle($cycle),
            'entries' => $entries->map(function ($entry) {
                return $this->formatEntry($entry);
            }),
            'totals' => $this->totals($entries),
            'archive' => $this->archiveRows($account),
        ]);
    }

    public function addEntry(Request $request, $id)
    {
        $this->authorizeAdmin($request);
        $request->validate([
            'date' => 'required|date',
            'type' => 'required|in:commission,bonus,monthly_extra,extra_profit,overtime,incentive,other',
            'calculation_method' => 'required|in:fixed,percentage',
            'base_amount' => 'nullable|numeric|min:0',
            'rate' => 'nullable|numeric|min:0',
            'amount' => 'nullable|numeric|min:0.01',
        ]);

        $entry = DB::transaction(function () use ($request, $id) {
            $account = EmployeeWageAccount::lockForUpdate()->findOrFail($id);
            $cycle = $this->currentCycle($account, true);
            $amount = $request->calculation_method === EmployeeWageEntry::METHOD_PERCENTAGE
                ? ((float) $request->base_amount * (float) $request->rate / 100)
                : (float) $request->amount;

            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'قيمة الحركة يجب أن تكون أكبر من صفر.']);
            }

            $entry = EmployeeWageEntry::create([
                'Ref' => $this->getEntryNumber(),
                'employee_wage_account_id' => $account->id,
                'employee_wage_cycle_id' => $cycle->id,
                'date' => Carbon::parse($request->date)->toDateString(),
                'type' => $request->type,
                'calculation_method' => $request->calculation_method,
                'base_amount' => $request->base_amount ?: 0,
                'rate' => $request->rate,
                'amount' => $amount,
                'signed_amount' => $amount,
                'notes' => $request->notes,
                'created_by' => Auth::id(),
            ]);

            $this->recalculateCycle($cycle);
            return $entry;
        }, 10);

        return response()->json(['success' => true, 'id' => $entry->id]);
    }

    public function reverse(Request $request, $id)
    {
        $this->authorizeAdmin($request);
        $request->validate(['reversal_reason' => 'required|string']);

        $entry = DB::transaction(function () use ($request, $id) {
            $original = EmployeeWageEntry::with('cycle')->lockForUpdate()->findOrFail($id);
            if ($original->type === EmployeeWageEntry::TYPE_REVERSAL) {
                throw ValidationException::withMessages(['entry' => 'لا يمكن عكس حركة عكسية.']);
            }
            if (EmployeeWageEntry::where('reversal_of_id', $original->id)->exists()) {
                throw ValidationException::withMessages(['entry' => 'تم عكس هذه الحركة مسبقاً.']);
            }

            $entry = EmployeeWageEntry::create([
                'Ref' => $this->getEntryNumber(),
                'employee_wage_account_id' => $original->employee_wage_account_id,
                'employee_wage_cycle_id' => $original->employee_wage_cycle_id,
                'date' => Carbon::now()->toDateString(),
                'type' => EmployeeWageEntry::TYPE_REVERSAL,
                'calculation_method' => EmployeeWageEntry::METHOD_FIXED,
                'base_amount' => 0,
                'amount' => abs($original->signed_amount),
                'signed_amount' => -1 * $original->signed_amount,
                'notes' => 'عكس حركة ' . $original->Ref,
                'created_by' => Auth::id(),
                'reversal_of_id' => $original->id,
                'reversal_reason' => $request->reversal_reason,
            ]);

            $this->recalculateCycle($original->cycle);
            return $entry;
        }, 10);

        return response()->json(['success' => true, 'id' => $entry->id]);
    }

    public function closeCycle(Request $request, $id)
    {
        $this->authorizeAdmin($request);

        $newCycle = DB::transaction(function () use ($request, $id) {
            $account = EmployeeWageAccount::lockForUpdate()->findOrFail($id);
            $cycle = $this->currentCycle($account, true);
            $this->recalculateCycle($cycle);
            $cycle->update([
                'status' => EmployeeWageCycle::STATUS_CLOSED,
                'closed_at' => Carbon::now(),
                'closed_by' => Auth::id(),
                'settled_amount' => $request->filled('settled_amount') ? (float) $request->settled_amount : $cycle->net_total,
                'closing_notes' => $request->closing_notes,
            ]);

            return EmployeeWageCycle::create([
                'Ref' => $this->getCycleNumber(),
                'employee_wage_account_id' => $account->id,
                'status' => EmployeeWageCycle::STATUS_OPEN,
                'started_at' => Carbon::now(),
            ]);
        }, 10);

        return response()->json(['success' => true, 'cycle_id' => $newCycle->id]);
    }

    private function filteredEntries(Request $request, EmployeeWageCycle $cycle)
    {
        return EmployeeWageEntry::where('employee_wage_cycle_id', $cycle->id)
            ->when($request->period === 'this_month', function ($query) {
                return $query->whereBetween('date', [Carbon::now()->startOfMonth()->toDateString(), Carbon::now()->endOfMonth()->toDateString()]);
            })
            ->when($request->period === 'last_month', function ($query) {
                $month = Carbon::now()->subMonth();
                return $query->whereBetween('date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()]);
            })
            ->when($request->period === 'custom' && $request->filled('date_from'), function ($query) use ($request) {
                return $query->whereDate('date', '>=', $request->date_from);
            })
            ->when($request->period === 'custom' && $request->filled('date_to'), function ($query) use ($request) {
                return $query->whereDate('date', '<=', $request->date_to);
            });
    }

    private function currentCycle(EmployeeWageAccount $account, $lock = false)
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

    private function recalculateCycle(EmployeeWageCycle $cycle)
    {
        $balance = 0;
        $entries = $cycle->entries()->orderBy('date')->orderBy('id')->get();
        foreach ($entries as $entry) {
            $balance += $entry->signed_amount;
            $entry->update(['balance_after' => $balance]);
        }

        $cycle->update([
            'total_commissions' => $entries->where('type', EmployeeWageEntry::TYPE_COMMISSION)->sum('signed_amount'),
            'total_bonuses' => $entries->where('type', EmployeeWageEntry::TYPE_BONUS)->sum('signed_amount'),
            'total_additions' => $entries->whereNotIn('type', [
                EmployeeWageEntry::TYPE_COMMISSION,
                EmployeeWageEntry::TYPE_BONUS,
                EmployeeWageEntry::TYPE_REVERSAL,
            ])->sum('signed_amount'),
            'net_total' => $balance,
        ]);
    }

    private function totals($entries)
    {
        return [
            'total_commissions' => $entries->where('type', EmployeeWageEntry::TYPE_COMMISSION)->sum('signed_amount'),
            'total_bonuses' => $entries->where('type', EmployeeWageEntry::TYPE_BONUS)->sum('signed_amount'),
            'total_additions' => $entries->whereNotIn('type', [
                EmployeeWageEntry::TYPE_COMMISSION,
                EmployeeWageEntry::TYPE_BONUS,
                EmployeeWageEntry::TYPE_REVERSAL,
            ])->sum('signed_amount'),
            'net_total' => $entries->sum('signed_amount'),
        ];
    }

    private function archiveRows(EmployeeWageAccount $account)
    {
        return $account->cycles()->with('closer')
            ->where('status', EmployeeWageCycle::STATUS_CLOSED)
            ->orderByDesc('closed_at')
            ->get()
            ->map(function ($cycle) {
                return $this->formatCycle($cycle);
            });
    }

    private function formatAccount(EmployeeWageAccount $account, EmployeeWageCycle $cycle)
    {
        return [
            'id' => $account->id,
            'Ref' => $account->Ref,
            'employee_name' => $account->employee_name,
            'employee_id' => $account->employee_id,
            'account_type' => $account->account_type,
            'default_rate' => number_format($account->default_rate, 2, '.', ''),
            'default_wage' => number_format($account->default_wage, 2, '.', ''),
            'status' => $account->status,
            'notes' => $account->notes,
            'created_by_name' => optional($account->creator)->username,
            'current_balance' => number_format($cycle->net_total, 2, '.', ''),
            'cycle_id' => $cycle->id,
        ];
    }

    private function formatCycle(EmployeeWageCycle $cycle)
    {
        return [
            'id' => $cycle->id,
            'Ref' => $cycle->Ref,
            'status' => $cycle->status,
            'started_at' => $cycle->started_at,
            'closed_at' => $cycle->closed_at,
            'closed_by_name' => optional($cycle->closer)->username,
            'total_commissions' => number_format($cycle->total_commissions, 2, '.', ''),
            'total_bonuses' => number_format($cycle->total_bonuses, 2, '.', ''),
            'total_additions' => number_format($cycle->total_additions, 2, '.', ''),
            'settled_amount' => number_format($cycle->settled_amount, 2, '.', ''),
            'net_total' => number_format($cycle->net_total, 2, '.', ''),
            'closing_notes' => $cycle->closing_notes,
        ];
    }

    private function formatEntry(EmployeeWageEntry $entry)
    {
        return [
            'id' => $entry->id,
            'Ref' => $entry->Ref,
            'date' => $entry->date ? $entry->date->format('Y-m-d') : null,
            'type' => $entry->type,
            'calculation_method' => $entry->calculation_method,
            'base_amount' => number_format($entry->base_amount, 2, '.', ''),
            'rate' => $entry->rate === null ? null : number_format($entry->rate, 2, '.', ''),
            'amount' => number_format($entry->amount, 2, '.', ''),
            'signed_amount' => number_format($entry->signed_amount, 2, '.', ''),
            'balance_after' => number_format($entry->balance_after, 2, '.', ''),
            'notes' => $entry->notes,
            'created_by_name' => optional($entry->creator)->username,
            'reversal_of_id' => $entry->reversal_of_id,
            'reversal_reason' => $entry->reversal_reason,
            'created_at' => $entry->created_at,
        ];
    }

    private function authorizeAdmin(Request $request)
    {
        if (!$request->user('api') || !$request->user('api')->hasAdminFeatureAccess()) {
            abort(403);
        }
    }

    private function getAccountNumber()
    {
        $last = EmployeeWageAccount::latest('id')->first();
        return 'EWA_' . str_pad($last ? $last->id + 1 : 1, 4, '0', STR_PAD_LEFT);
    }

    private function getCycleNumber()
    {
        $last = EmployeeWageCycle::latest('id')->first();
        return 'EWC_' . str_pad($last ? $last->id + 1 : 1, 4, '0', STR_PAD_LEFT);
    }

    private function getEntryNumber()
    {
        $last = EmployeeWageEntry::latest('id')->first();
        return 'EWE_' . str_pad($last ? $last->id + 1 : 1, 4, '0', STR_PAD_LEFT);
    }
}
