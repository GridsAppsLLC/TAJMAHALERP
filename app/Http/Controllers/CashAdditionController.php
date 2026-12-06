<?php

namespace App\Http\Controllers;

use App\Models\CashAddition;
use App\Models\Role;
use App\Models\Sale;
use App\Models\Take;
use App\Models\User;
use App\utils\helpers;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CashAdditionController extends BaseController
{
    public function index(Request $request)
    {
        $this->authorizeFeatureOr($request, 'cash_additions_admin', 'view', Take::class);

        $perPage = $request->limit ?: 25;
        $pageStart = \Request::get('page', 1);
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField ?: 'id';
        $dir = $request->SortType === 'asc' ? 'asc' : 'desc';

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        $query = CashAddition::with('cashier', 'creator', 'sale.client')
            ->where('deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', Auth::user()->id);
                }
            })
            ->when($request->date_from && $request->date_to, function ($query) use ($request) {
                return $query->whereBetween('date', [$request->date_from, $request->date_to]);
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->search);
                return $query->where(function ($query) use ($search) {
                    $query->where('Ref', 'LIKE', "%{$search}%")
                        ->orWhere('type', 'LIKE', "%{$search}%")
                        ->orWhere('sale_ref', 'LIKE', "%{$search}%")
                        ->orWhere('order_number', 'LIKE', "%{$search}%")
                        ->orWhere('reason', 'LIKE', "%{$search}%")
                        ->orWhere('delivery_employee', 'LIKE', "%{$search}%")
                        ->orWhere('amount', $search)
                        ->orWhereHas('cashier', function ($q) use ($search) {
                            $q->where('username', 'LIKE', "%{$search}%")
                                ->orWhere('firstname', 'LIKE', "%{$search}%")
                                ->orWhere('lastname', 'LIKE', "%{$search}%");
                        });
                });
            });

        $sortable = [
            'id' => 'id',
            'date' => 'date',
            'Ref' => 'Ref',
            'amount' => 'amount',
            'type' => 'type',
            'sale_ref' => 'sale_ref',
            'reason' => 'reason',
            'status' => 'status',
        ];

        $totalRows = $query->count();
        $totalAmount = (clone $query)->where('status', CashAddition::STATUS_ACTIVE)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'deduction' THEN -amount ELSE amount END), 0) as total")
            ->value('total');
        if ($order === 'signed_amount') {
            // Match the signed amount shown in the cash movements table.
            $query->orderByRaw("CASE WHEN type = 'deduction' THEN -amount ELSE amount END " . $dir);
        } else {
            $query->orderBy($sortable[$order] ?? 'id', $dir);
        }
        if ($order !== 'id') {
            $query->orderBy('id', $dir);
        }
        $rows = $query->offset($offSet)
            ->limit($perPage)
            ->get();

        return response()->json([
            'cash_additions' => $rows->map(function ($row) {
                return [
                    'id' => $row->id,
                    'Ref' => $row->Ref,
                    'date' => $row->date,
                    'type' => $row->type ?: CashAddition::TYPE_ADDITION,
                    'cashier_name' => optional($row->cashier)->username,
                    'created_by_name' => optional($row->creator)->username,
                    'amount' => number_format($row->amount, 2, '.', ''),
                    'signed_amount' => number_format($row->type === CashAddition::TYPE_DEDUCTION ? -1 * $row->amount : $row->amount, 2, '.', ''),
                    'sale_ref' => $row->sale_ref,
                    'order_number' => $row->order_number,
                    'reason' => $row->reason,
                    'delivery_employee' => $row->delivery_employee,
                    'status' => $row->status,
                    'notes' => $row->notes,
                    'cancel_reason' => $row->cancel_reason,
                    'reservation_deposit_id' => $row->reservation_deposit_id,
                ];
            }),
            'totalRows' => $totalRows,
            'total_amount' => $totalAmount,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeFeatureOr($request, 'cash_additions_admin', 'create', Take::class);
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'type' => 'nullable|in:addition,deduction',
            'sale_ref' => 'nullable|string|max:192',
            'order_number' => 'nullable|string|max:192',
            'reason' => 'required|string|max:192',
            'delivery_employee' => 'nullable|string|max:192',
            'notes' => 'nullable|string',
        ]);

        $cashAddition = DB::transaction(function () use ($request) {
            $sale = null;
            if ($request->filled('sale_ref')) {
                $sale = $this->findSaleByRef($request->sale_ref);

                if (!$sale) {
                    throw ValidationException::withMessages(['sale_ref' => 'رقم الفاتورة غير موجود.']);
                }

                $exists = CashAddition::where('sale_id', $sale->id)
                    ->whereNull('reservation_deposit_id')
                    ->where('status', CashAddition::STATUS_ACTIVE)
                    ->where('deleted_at', '=', null)
                    ->first();

                if ($exists) {
                    throw ValidationException::withMessages(['sale_ref' => 'تنبيه: تم تسجيل تحصيل هذه الفاتورة مسبقاً.']);
                }
            }

            return CashAddition::create([
                'Ref' => $this->getNumberOrder(),
                'date' => Carbon::now(),
                'type' => $request->type ?: CashAddition::TYPE_ADDITION,
                'user_id' => Auth::user()->id,
                'created_by' => Auth::user()->id,
                'sale_id' => $sale ? $sale->id : null,
                'sale_ref' => $sale ? $sale->Ref : $request->sale_ref,
                'order_number' => $request->order_number,
                'reason' => $request->reason,
                'delivery_employee' => $request->delivery_employee,
                'amount' => $request->amount,
                'status' => CashAddition::STATUS_ACTIVE,
                'notes' => $request->notes,
            ]);
        }, 10);

        return response()->json(['success' => true, 'id' => $cashAddition->id]);
    }

    public function cancel(Request $request, $id)
    {
        $this->authorizeFeatureOr($request, 'cash_additions_admin', 'delete', Take::class);
        $request->validate(['cancel_reason' => 'required']);

        $cashAddition = CashAddition::where('deleted_at', '=', null)->findOrFail($id);
        if ($cashAddition->reservation_deposit_id) {
            throw ValidationException::withMessages(['cancel_reason' => 'هذه الحركة مرتبطة بعربون؛ يتم تعديلها أو إرجاعها من الحجز أو صفحة العربونات.']);
        }
        if ($cashAddition->status === CashAddition::STATUS_CANCELED) {
            return response()->json(['success' => true]);
        }

        $cashAddition->update([
            'status' => CashAddition::STATUS_CANCELED,
            'cancel_reason' => $request->cancel_reason,
            'canceled_by' => Auth::user()->id,
            'canceled_at' => Carbon::now(),
        ]);

        return response()->json(['success' => true]);
    }

    public function lookupSale(Request $request)
    {
        $this->authorizeFeatureOr($request, 'cash_additions_admin', 'view', Take::class);
        $request->validate(['sale_ref' => 'required|string|max:192']);

        $sale = $this->findSaleByRef($request->sale_ref);

        if (!$sale) {
            return response()->json(['sale' => null, 'collected' => false]);
        }

        $cashAddition = CashAddition::with('cashier')
            ->where('sale_id', $sale->id)
            ->whereNull('reservation_deposit_id')
            ->where('status', CashAddition::STATUS_ACTIVE)
            ->where('deleted_at', '=', null)
            ->first();

        return response()->json([
            'sale' => [
                'id' => $sale->id,
                'Ref' => $sale->Ref,
                'date' => $sale->date,
                'GrandTotal' => number_format($sale->GrandTotal, 2, '.', ''),
                'client_name' => optional($sale->client)->name,
                'client_phone' => optional($sale->client)->phone,
                'created_by' => optional($sale->user)->username,
            ],
            'collected' => (bool) $cashAddition,
            'cash_addition' => $cashAddition ? [
                'Ref' => $cashAddition->Ref,
                'amount' => number_format($cashAddition->amount, 2, '.', ''),
                'cashier_name' => optional($cashAddition->cashier)->username,
                'date' => $cashAddition->date,
            ] : null,
        ]);
    }

    public function getNumberOrder()
    {
        $last = DB::table('cash_additions')->where('Ref', 'like', 'CashAdd_%')->latest('id')->first();
        if ($last) {
            $parts = explode('_', $last->Ref);
            return $parts[0] . '_' . ((int) ($parts[1] ?? 1111) + 1);
        }
        return 'CashAdd_1111';
    }

    private function findSaleByRef($saleRef)
    {
        $saleRef = trim((string) $saleRef);
        $compactRef = preg_replace('/\s+/', '', $saleRef);
        $numericRef = preg_replace('/\D+/', '', $compactRef);

        return Sale::with('client', 'user')
            ->where('deleted_at', '=', null)
            ->where(function ($query) use ($saleRef, $compactRef, $numericRef) {
                $query->where('Ref', $saleRef)
                    ->orWhere('Ref', $compactRef);

                if ($numericRef !== '') {
                    $query->orWhere('Ref', 'SL_' . $numericRef)
                        ->orWhere('Ref', 'LIKE', '%_' . $numericRef);
                }
            })
            ->orderBy('id', 'desc')
            ->first();
    }
}
