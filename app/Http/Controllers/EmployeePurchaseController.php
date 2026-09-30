<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\EmployeePurchaseAccount;
use App\Models\EmployeePurchaseAudit;
use App\Models\EmployeePurchaseDetail;
use App\Models\PaymentSale;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseEmployee;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Models\product_warehouse;
use App\Services\ReservationsService;
use App\utils\helpers;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use PDF;

class EmployeePurchaseController extends BaseController
{
    public function index(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', EmployeePurchaseAccount::class);

        $perPage = $request->limit ?: 25;
        $pageStart = \Request::get('page', 1);
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField ?: 'id';
        $dir = $request->SortType == 'none' ? 'desc' : ($request->SortType ?: 'desc');

        $query = EmployeePurchaseAccount::with('warehouse', 'user', 'approver')
            ->where('deleted_at', '=', null)
            ->when($request->filled('search'), function ($query) use ($request) {
                $terms = collect(preg_split('/\s+/', trim($request->search)))
                    ->filter()
                    ->take(5);

                return $query->where(function ($query) use ($terms) {
                    foreach ($terms as $term) {
                        $query->where(function ($query) use ($term) {
                            $query->where('Ref', 'LIKE', "%{$term}%")
                                ->orWhere('employee_name', 'LIKE', "%{$term}%")
                                ->orWhere('employee_code', 'LIKE', "%{$term}%");
                        });
                    }
                });
            })
            ->when($request->filled('employee_id'), function ($query) use ($request) {
                return $query->where('employee_id', $request->employee_id);
            })
            ->when($request->filled('month'), function ($query) use ($request) {
                return $query->where('month', Carbon::parse($request->month)->startOfMonth()->toDateString());
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                return $query->where('status', $request->status);
            });

        $totalRows = $query->count();
        $accounts = $query->offset($offSet)->limit($perPage)->orderBy($order, $dir)->get();

        return response()->json([
            'accounts' => $accounts->map(function ($account) {
                return $this->formatAccount($account);
            }),
            'totalRows' => $totalRows,
        ]);
    }

    public function elements(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', EmployeePurchaseAccount::class);

        return response()->json([
            'warehouses' => Warehouse::where('deleted_at', '=', null)->get(['id', 'name']),
            'employees' => PurchaseEmployee::where('is_active', 1)
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
        ]);
    }

    // Opens the employee's account: her current open cycle, or a new one if all are approved.
    // An employee never has two open cycles, so the same person can't end up with two accounts.
    public function store(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'create', EmployeePurchaseAccount::class);
        $request->validate([
            'employee_id' => 'required|integer',
            'warehouse_id' => 'required|integer',
            'month' => 'nullable|date',
        ], [
            'employee_id.required' => 'اختر الموظفة من القائمة.',
        ]);

        $account = DB::transaction(function () use ($request) {
            $employee = PurchaseEmployee::lockForUpdate()->find($request->employee_id);
            if (!$employee || !$employee->is_active) {
                throw ValidationException::withMessages(['employee_id' => 'الموظفة غير موجودة أو غير فعّالة.']);
            }

            $open = $employee->openCycle()->first();
            if ($open) {
                return $open;
            }

            $account = EmployeePurchaseAccount::create([
                'Ref' => $this->getNumberOrder(),
                'employee_id' => $employee->id,
                'employee_name' => $employee->name,
                'employee_code' => $employee->code,
                'month' => Carbon::parse($request->month ?: Carbon::now())->startOfMonth()->toDateString(),
                'warehouse_id' => $request->warehouse_id,
                'user_id' => Auth::id(),
                'status' => EmployeePurchaseAccount::STATUS_OPEN,
                'notes' => $request->notes,
            ]);
            $this->audit($account, null, 'account_opened', null, $account->toArray());

            return $account;
        }, 10);

        return response()->json(['success' => true, 'id' => $account->id]);
    }

    public function show(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'view', EmployeePurchaseAccount::class);
        $account = EmployeePurchaseAccount::with(
            'warehouse', 'user', 'approver', 'sale',
            'details.product', 'details.productVariant', 'details.addedBy',
            'audits.user'
        )->findOrFail($id);

        return response()->json($this->formatAccount($account, true));
    }

    public function addDetail(Request $request, ReservationsService $reservations, $id)
    {
        $this->authorizeForUser($request->user('api'), 'create', EmployeePurchaseAccount::class);
        $account = $this->editableAccount($id);
        $request->validate([
            'product_id' => 'required|integer',
            'quantity' => 'required|numeric|min:0.01',
            'price' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
        ]);

        $detailData = $request->only('product_id', 'product_variant_id', 'sale_unit_id', 'quantity');
        $reservations->assertAvailable($account->warehouse_id, $detailData);

        $detail = EmployeePurchaseDetail::create([
            'date' => Carbon::now(),
            'employee_purchase_account_id' => $account->id,
            'product_id' => $request->product_id,
            'product_variant_id' => $request->product_variant_id,
            'sale_unit_id' => $request->sale_unit_id,
            'status' => EmployeePurchaseDetail::STATUS_HELD,
            'price' => $request->price,
            'discount' => $request->discount ?: 0,
            'quantity' => $request->quantity,
            'total' => $this->lineTotal($request->quantity, $request->price, $request->discount ?: 0),
            'color' => $request->color,
            'size' => $request->size,
            'added_by' => Auth::id(),
        ]);

        $this->recalculate($account);
        $this->audit($account, $detail, 'detail_added', null, $detail->toArray());

        return response()->json(['success' => true, 'id' => $detail->id]);
    }

    public function updateDetail(Request $request, ReservationsService $reservations, $accountId, $detailId)
    {
        $this->authorizeForUser($request->user('api'), 'update', EmployeePurchaseAccount::class);
        $account = $this->editableAccount($accountId);
        $detail = $account->details()->where('status', EmployeePurchaseDetail::STATUS_HELD)->findOrFail($detailId);
        $old = $detail->toArray();

        $data = $request->only('quantity', 'price', 'discount', 'color', 'size');
        $detail->fill(array_filter($data, function ($value) {
            return $value !== null;
        }));
        $detail->total = $this->lineTotal($detail->quantity, $detail->price, $detail->discount);

        $reservations->assertAvailable($account->warehouse_id, $detail->toArray(), null, null, $detail->id);
        $detail->save();

        $this->recalculate($account);
        $this->audit($account, $detail, 'detail_updated', $old, $detail->fresh()->toArray());

        return response()->json(['success' => true]);
    }

    public function returnDetail(Request $request, $accountId, $detailId)
    {
        $this->authorizeForUser($request->user('api'), 'delete', EmployeePurchaseAccount::class);
        $account = $this->editableAccount($accountId);
        $detail = $account->details()->where('status', EmployeePurchaseDetail::STATUS_HELD)->findOrFail($detailId);
        $old = $detail->toArray();
        $detail->update(['status' => EmployeePurchaseDetail::STATUS_RETURNED]);
        $this->recalculate($account);
        $this->audit($account, $detail, 'detail_returned', $old, $detail->fresh()->toArray());

        return response()->json(['success' => true]);
    }

    public function removeDetail(Request $request, $accountId, $detailId)
    {
        $this->authorizeForUser($request->user('api'), 'delete', EmployeePurchaseAccount::class);
        $account = $this->editableAccount($accountId);
        $detail = $account->details()->where('status', EmployeePurchaseDetail::STATUS_HELD)->findOrFail($detailId);
        $old = $detail->toArray();
        $detail->update(['status' => EmployeePurchaseDetail::STATUS_REMOVED]);
        $this->recalculate($account);
        $this->audit($account, $detail, 'detail_removed', $old, $detail->fresh()->toArray());

        return response()->json(['success' => true]);
    }

    public function reopen(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'update', EmployeePurchaseAccount::class);

        DB::transaction(function () use ($id) {
            $account = EmployeePurchaseAccount::with('sale')->lockForUpdate()->findOrFail($id);
            if ($account->status !== EmployeePurchaseAccount::STATUS_APPROVED) {
                return;
            }
            $otherOpen = $account->employee_id && EmployeePurchaseAccount::where('employee_id', $account->employee_id)
                ->where('status', EmployeePurchaseAccount::STATUS_OPEN)
                ->where('id', '!=', $account->id)
                ->exists();
            if ($otherOpen) {
                throw ValidationException::withMessages(['account' => 'لدى الموظفة دورة مفتوحة، اعتمديها أولاً قبل تعديل هذه الدورة.']);
            }

            $old = $account->toArray();
            $sale = $account->sale;
            if ($sale) {
                $saleDetails = SaleDetail::where('sale_id', $sale->id)->get();
                foreach ($saleDetails as $saleDetail) {
                    $this->restoreStock($sale->warehouse_id, $saleDetail);
                    $saleDetail->delete();
                    addProductQuantityHelper($saleDetail->product_id);
                }

                PaymentSale::where('sale_id', $sale->id)->delete();
                $sale->delete();
            }

            $account->update([
                'status' => EmployeePurchaseAccount::STATUS_OPEN,
                'approved_at' => null,
                'approved_by' => null,
                'sale_id' => null,
            ]);

            $this->audit($account, null, 'account_reopened', $old, $account->fresh()->toArray());
        }, 10);

        return response()->json(['success' => true]);
    }

    public function approve(Request $request, ReservationsService $reservations, $id)
    {
        $this->authorizeForUser($request->user('api'), 'approve', EmployeePurchaseAccount::class);
        $request->validate([
            'salary_deducted_amount' => 'nullable|numeric|min:0',
        ]);

        $saleId = DB::transaction(function () use ($request, $reservations, $id) {
            $account = EmployeePurchaseAccount::with('activeDetails')->lockForUpdate()->findOrFail($id);
            if ($account->status !== EmployeePurchaseAccount::STATUS_OPEN) {
                throw ValidationException::withMessages(['account' => 'تم اعتماد هذا الحساب مسبقاً.']);
            }
            if ($account->activeDetails->isEmpty()) {
                throw ValidationException::withMessages(['details' => 'لا توجد قطع لاعتمادها.']);
            }
            if ($request->has('salary_deducted_amount')) {
                $this->assertDeductionWithinTotal($request->salary_deducted_amount, $account->GrandTotal);
            }

            $client = $this->employeeClient($account);
            $sale = Sale::create([
                'is_pos' => 1,
                'notes' => 'مشتريات موظفة ' . $account->Ref,
                'date' => Carbon::now(),
                'Ref' => app('App\Http\Controllers\SalesController')->getNumberOrder(),
                'client_id' => $client->id,
                'warehouse_id' => $account->warehouse_id,
                'tax_rate' => 0,
                'TaxNet' => 0,
                'discount' => $account->discount_total,
                'shipping' => 0,
                'GrandTotal' => $account->GrandTotal,
                'type_sale' => Sale::$Sale_TYPE_OFFLINE,
                'statut' => 'completed',
                'user_id' => Auth::id(),
                'paid_amount' => 0,
                'payment_statut' => 'unpaid',
            ]);

            foreach ($account->activeDetails as $detail) {
                $reservations->assertAvailable($account->warehouse_id, $detail->toArray(), null, $account->id);
                SaleDetail::create([
                    'date' => Carbon::now(),
                    'sale_id' => $sale->id,
                    'sale_unit_id' => $detail->sale_unit_id,
                    'quantity' => $detail->quantity,
                    'product_id' => $detail->product_id,
                    'product_variant_id' => $detail->product_variant_id,
                    'total' => $detail->total,
                    'price' => $detail->price,
                    'TaxNet' => 0,
                    'tax_method' => '1',
                    'discount' => $detail->discount,
                    'discount_method' => '2',
                ]);
                $this->decrementStock($account->warehouse_id, $detail);
                addProductQuantityHelper($detail->product_id);
            }

            // A deduction saved earlier may predate removed items: cap it rather than reject it.
            $deducted = $request->has('salary_deducted_amount')
                ? (float) $request->salary_deducted_amount
                : ($account->salary_deducted_amount > 0 ? min($account->salary_deducted_amount, $account->GrandTotal) : $account->GrandTotal);

            $account->update([
                'status' => EmployeePurchaseAccount::STATUS_APPROVED,
                'approved_at' => Carbon::now(),
                'approved_by' => Auth::id(),
                'sale_id' => $sale->id,
                'salary_deducted_amount' => $deducted,
                'salary_remaining_amount' => max(0, $account->GrandTotal - $deducted),
                'salary_payment_status' => $deducted >= $account->GrandTotal ? 'paid' : ($deducted > 0 ? 'partial' : 'pending'),
            ]);
            $this->audit($account, null, 'account_approved', null, ['sale_id' => $sale->id]);

            return $sale->id;
        }, 10);

        return response()->json(['success' => true, 'sale_id' => $saleId]);
    }

    public function salaryDeduction(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'update', EmployeePurchaseAccount::class);
        $request->validate([
            'salary_deducted_amount' => 'required|numeric|min:0',
        ]);

        $account = EmployeePurchaseAccount::with(
            'warehouse', 'user', 'approver', 'sale',
            'details.product', 'details.productVariant', 'details.addedBy',
            'audits.user'
        )->findOrFail($id);
        $this->assertDeductionWithinTotal($request->salary_deducted_amount, $account->GrandTotal);
        $old = $account->toArray();
        $deducted = (float) $request->salary_deducted_amount;
        $account->update([
            'salary_deducted_amount' => $deducted,
            'salary_remaining_amount' => max(0, $account->GrandTotal - $deducted),
            'salary_payment_status' => $deducted >= $account->GrandTotal ? 'paid' : ($deducted > 0 ? 'partial' : 'pending'),
        ]);
        $account = $account->fresh([
            'warehouse', 'user', 'approver', 'sale',
            'details.product', 'details.productVariant', 'details.addedBy',
            'audits.user'
        ]);
        $this->audit($account, null, 'salary_deduction_updated', $old, $account->toArray());

        return response()->json($this->formatAccount($account, true));
    }

    public function report(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'report', EmployeePurchaseAccount::class);
        $month = Carbon::parse($request->month ?: Carbon::now())->startOfMonth()->toDateString();
        $rows = EmployeePurchaseAccount::with('activeDetails')
            ->where('deleted_at', '=', null)
            ->where('month', $month)
            ->get()
            ->map(function ($account) {
                $account->pieces_count = $account->activeDetails->sum('quantity');
                unset($account->activeDetails);
                return $account;
            });

        return response()->json([
            'month' => $month,
            'rows' => $rows,
            'totals' => [
                'accounts' => $rows->count(),
                'open' => $rows->where('status', EmployeePurchaseAccount::STATUS_OPEN)->count(),
                'approved' => $rows->where('status', EmployeePurchaseAccount::STATUS_APPROVED)->count(),
                'subtotal' => $rows->sum('subtotal'),
                'discount_total' => $rows->sum('discount_total'),
                'GrandTotal' => $rows->sum('GrandTotal'),
                'salary_deducted_amount' => $rows->sum('salary_deducted_amount'),
                'salary_remaining_amount' => $rows->sum('salary_remaining_amount'),
            ],
        ]);
    }

    public function printInvoice($id)
    {
        $account = EmployeePurchaseAccount::with('warehouse', 'approver', 'details.product', 'details.productVariant')->findOrFail($id);
        return view('pdf.employee_purchase_invoice', ['account' => $account]);
    }

    public function getNumberOrder()
    {
        // Include deleted cycles: Ref is unique across all rows, so reusing a deleted one's number fails.
        $last = EmployeePurchaseAccount::withTrashed()->latest('id')->first();
        $next = $last ? $last->id + 1 : 1;
        return 'EP_' . str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    private function editableAccount($id)
    {
        $account = EmployeePurchaseAccount::findOrFail($id);
        if ($account->status !== EmployeePurchaseAccount::STATUS_OPEN) {
            throw ValidationException::withMessages(['account' => 'لا يمكن تعديل حساب موظفة معتمد.']);
        }
        return $account;
    }

    private function recalculate(EmployeePurchaseAccount $account)
    {
        $details = $account->details()->where('status', EmployeePurchaseDetail::STATUS_HELD)->get();
        $subtotal = $details->sum(function ($detail) {
            return $detail->quantity * $detail->price;
        });
        $discount = $details->sum('discount');
        $account->update([
            'subtotal' => $subtotal,
            'discount_total' => $discount,
            'GrandTotal' => max(0, $subtotal - $discount),
            'salary_remaining_amount' => max(0, max(0, $subtotal - $discount) - $account->salary_deducted_amount),
        ]);
    }

    private function assertDeductionWithinTotal($deducted, $grandTotal)
    {
        if (round((float) $deducted, 2) > round((float) $grandTotal, 2)) {
            throw ValidationException::withMessages([
                'salary_deducted_amount' => 'المبلغ المقتطع من الراتب لا يمكن أن يكون أكبر من مجموع الفاتورة (' . number_format($grandTotal, 2) . ').',
            ]);
        }
    }

    private function lineTotal($quantity, $price, $discount)
    {
        return max(0, ((float) $quantity * (float) $price) - (float) $discount);
    }

    private function audit(EmployeePurchaseAccount $account, $detail, $action, $old, $new)
    {
        EmployeePurchaseAudit::create([
            'employee_purchase_account_id' => $account->id,
            'employee_purchase_detail_id' => $detail ? $detail->id : null,
            'user_id' => Auth::id(),
            'action' => $action,
            'old_value' => $old ? json_encode($old, JSON_UNESCAPED_UNICODE) : null,
            'new_value' => $new ? json_encode($new, JSON_UNESCAPED_UNICODE) : null,
        ]);
    }

    // One POS client per employee (not per cycle), so her approved sales stay together.
    private function employeeClient(EmployeePurchaseAccount $account)
    {
        $code = $account->employee_code ?: (900000 + ($account->employee_id ?: $account->id));
        return Client::firstOrCreate([
            'code' => $code,
        ], [
            'name' => $account->employee_name,
            'city' => '-',
            'phone' => '-',
            'adresse' => 'مشتريات موظفة',
        ]);
    }

    private function decrementStock($warehouseId, EmployeePurchaseDetail $detail)
    {
        $stock = product_warehouse::where('warehouse_id', $warehouseId)
            ->where('product_id', $detail->product_id)
            ->where('deleted_at', '=', null)
            ->when($detail->product_variant_id, function ($query) use ($detail) {
                return $query->where('product_variant_id', $detail->product_variant_id);
            }, function ($query) {
                return $query->whereNull('product_variant_id');
            })
            ->first();

        if (!$stock) {
            throw ValidationException::withMessages(['quantity' => 'المنتج غير موجود في المخزن.']);
        }

        $unit = $detail->sale_unit_id ? Unit::find($detail->sale_unit_id) : null;
        $baseQuantity = $unit && $unit->operator == '/'
            ? $detail->quantity / $unit->operator_value
            : ($unit ? $detail->quantity * $unit->operator_value : $detail->quantity);

        if ($stock->qte < $baseQuantity) {
            throw ValidationException::withMessages(['quantity' => 'الكمية المطلوبة أكبر من كمية المخزون.']);
        }

        $stock->qte -= $baseQuantity;
        $stock->save();
    }

    private function restoreStock($warehouseId, SaleDetail $detail)
    {
        $stock = product_warehouse::where('warehouse_id', $warehouseId)
            ->where('product_id', $detail->product_id)
            ->where('deleted_at', '=', null)
            ->when($detail->product_variant_id, function ($query) use ($detail) {
                return $query->where('product_variant_id', $detail->product_variant_id);
            }, function ($query) {
                return $query->whereNull('product_variant_id');
            })
            ->first();

        if (!$stock) {
            DB::table('product_warehouse')->insert([
                'product_id' => $detail->product_id,
                'product_variant_id' => $detail->product_variant_id,
                'warehouse_id' => $warehouseId,
                'qte' => 0,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);

            $stock = product_warehouse::where('warehouse_id', $warehouseId)
                ->where('product_id', $detail->product_id)
                ->when($detail->product_variant_id, function ($query) use ($detail) {
                    return $query->where('product_variant_id', $detail->product_variant_id);
                }, function ($query) {
                    return $query->whereNull('product_variant_id');
                })
                ->first();
        }

        $unit = $detail->sale_unit_id ? Unit::find($detail->sale_unit_id) : null;
        $baseQuantity = $unit && $unit->operator == '/'
            ? $detail->quantity / $unit->operator_value
            : ($unit ? $detail->quantity * $unit->operator_value : $detail->quantity);

        $stock->qte += $baseQuantity;
        $stock->save();
    }

    private function formatAccount(EmployeePurchaseAccount $account, $withDetails = false)
    {
        $item = [
            'id' => $account->id,
            'Ref' => $account->Ref,
            'employee_id' => $account->employee_id,
            'employee_name' => $account->employee_name,
            'employee_code' => $account->employee_code,
            'month' => $account->month ? $account->month->format('Y-m') : null,
            'status' => $account->status,
            'warehouse_id' => $account->warehouse_id,
            'warehouse_name' => optional($account->warehouse)->name,
            'created_by' => optional($account->user)->username,
            'approved_by' => optional($account->approver)->username,
            'approved_at' => $account->approved_at,
            'subtotal' => number_format($account->subtotal, 2, '.', ''),
            'discount_total' => number_format($account->discount_total, 2, '.', ''),
            'GrandTotal' => number_format($account->GrandTotal, 2, '.', ''),
            'salary_deducted_amount' => number_format($account->salary_deducted_amount, 2, '.', ''),
            'salary_remaining_amount' => number_format($account->salary_remaining_amount, 2, '.', ''),
            'salary_payment_status' => $account->salary_payment_status,
            'sale_id' => $account->sale_id,
        ];

        if ($withDetails) {
            $item['details'] = $account->details->map(function ($detail) {
                return [
                    'id' => $detail->id,
                    'status' => $detail->status,
                    'product_id' => $detail->product_id,
                    'product_variant_id' => $detail->product_variant_id,
                    'sale_unit_id' => $detail->sale_unit_id,
                    'code' => optional($detail->productVariant)->name
                        ? optional($detail->productVariant)->name . '-' . optional($detail->product)->code
                        : optional($detail->product)->code,
                    'name' => optional($detail->product)->name,
                    'color' => $detail->color,
                    'size' => $detail->size,
                    'quantity' => $detail->quantity,
                    'price' => $detail->price,
                    'discount' => $detail->discount,
                    'total' => $detail->total,
                    'added_by' => optional($detail->addedBy)->username,
                    'date' => $detail->date,
                ];
            });
            $item['audits'] = $account->audits->map(function ($audit) {
                return [
                    'id' => $audit->id,
                    'action' => $audit->action,
                    'user_name' => optional($audit->user)->username,
                    'old_value' => $audit->old_value,
                    'new_value' => $audit->new_value,
                    'created_at' => $audit->created_at,
                ];
            });
        }

        return $item;
    }
}
