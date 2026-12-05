<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\EmployeePurchaseAccount;
use App\Models\EmployeePurchaseDetail;
use App\Models\PurchaseEmployee;
use DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The «الموظفات» tab of employee purchases: the employee list the account dropdown is built
 * from, each with a summary of her single account (all cycles, open and approved).
 */
class PurchaseEmployeeController extends BaseController
{
    public function index(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', EmployeePurchaseAccount::class);

        $employees = PurchaseEmployee::query()
            ->withCount('cycles')
            ->withSum('cycles as total_purchases', 'GrandTotal')
            ->withSum('cycles as total_deducted', 'salary_deducted_amount')
            ->withSum('cycles as total_remaining', 'salary_remaining_amount')
            ->with('openCycle:id,employee_id,Ref,GrandTotal')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->search);
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('code', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get()
            ->map(function ($employee) {
                return $this->formatEmployee($employee);
            });

        return response()->json(['employees' => $employees]);
    }

    public function store(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'create', EmployeePurchaseAccount::class);
        $employee = PurchaseEmployee::create($this->validated($request));

        return response()->json(['success' => true, 'id' => $employee->id]);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'update', EmployeePurchaseAccount::class);
        $employee = PurchaseEmployee::findOrFail($id);
        $data = $this->validated($request, $employee->id);

        DB::transaction(function () use ($employee, $data) {
            $employee = PurchaseEmployee::lockForUpdate()->findOrFail($employee->id);
            $employee->update($data);
            if ($employee->client_id !== null) {
                Client::whereKey($employee->client_id)->whereNull('deleted_at')->update([
                    'name' => $employee->name,
                    'phone' => $employee->phone ?: '-',
                ]);
            }
            // Cycles keep a copy of the name/code for search, the list and printed invoices.
            EmployeePurchaseAccount::withTrashed()->where('employee_id', $employee->id)->update([
                'employee_name' => $employee->name,
                'employee_code' => $employee->code,
            ]);
        });

        return response()->json(['success' => true]);
    }

    // Removes the employee from the dropdown; her past cycles stay in the history.
    public function destroy(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'delete', EmployeePurchaseAccount::class);
        $employee = PurchaseEmployee::findOrFail($id);

        $hasHeldItems = EmployeePurchaseDetail::where('status', EmployeePurchaseDetail::STATUS_HELD)
            ->whereHas('account', function ($query) use ($employee) {
                $query->where('employee_id', $employee->id)->where('status', EmployeePurchaseAccount::STATUS_OPEN);
            })
            ->exists();
        if ($hasHeldItems) {
            throw ValidationException::withMessages([
                'employee' => 'لدى الموظفة دورة مفتوحة فيها قطع محجوزة، اعتمديها أو أرجعي القطع أولاً.',
            ]);
        }

        DB::transaction(function () use ($employee) {
            // An empty open cycle would otherwise linger with nobody to pick it.
            EmployeePurchaseAccount::where('employee_id', $employee->id)
                ->where('status', EmployeePurchaseAccount::STATUS_OPEN)
                ->delete();
            $employee->delete();
        });

        return response()->json(['success' => true]);
    }

    private function validated(Request $request, $ignoreId = null)
    {
        $unique = function ($column) use ($ignoreId) {
            return Rule::unique('purchase_employees', $column)->ignore($ignoreId)->whereNull('deleted_at');
        };

        $request->merge([
            'name' => trim(preg_replace('/\s+/u', ' ', (string) $request->name)),
            'code' => $request->filled('code') ? trim($request->code) : null,
        ]);

        $data = $request->validate([
            // Names may repeat; the employee number is what tells two employees apart.
            'name' => 'required|string|max:192',
            'code' => ['required', 'string', 'max:64', $unique('code')],
            'phone' => 'required|string|max:64',
            'is_active' => 'nullable|boolean',
            'notes' => 'nullable|string|max:1000',
        ], [
            'phone.required' => 'رقم الهاتف مطلوب.',
            'name.required' => 'اسم الموظفة مطلوب.',
            'code.required' => 'الرقم الوظيفي مطلوب.',
            'code.unique' => 'الرقم الوظيفي مستخدم لموظفة أخرى.',
        ]);
        $data['is_active'] = $request->has('is_active') ? (bool) $request->is_active : true;

        return $data;
    }

    private function formatEmployee(PurchaseEmployee $employee)
    {
        $open = $employee->openCycle;

        return [
            'id' => $employee->id,
            'name' => $employee->name,
            'code' => $employee->code,
            'phone' => $employee->phone,
            'is_active' => $employee->is_active,
            'notes' => $employee->notes,
            'cycles_count' => (int) $employee->cycles_count,
            'open_cycle' => $open ? [
                'id' => $open->id,
                'Ref' => $open->Ref,
                'GrandTotal' => number_format($open->GrandTotal, 2, '.', ''),
            ] : null,
            'total_purchases' => number_format((float) $employee->total_purchases, 2, '.', ''),
            'total_deducted' => number_format((float) $employee->total_deducted, 2, '.', ''),
            'total_remaining' => number_format((float) $employee->total_remaining, 2, '.', ''),
        ];
    }
}
