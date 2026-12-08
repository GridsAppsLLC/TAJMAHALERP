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

        $actor = $request->user('api');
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
            'cash_additions' => $rows->map(function ($row) use ($actor) {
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
                    'can_edit' => $this->canEditCashMovement($actor, $row) && !$row->reservation_deposit_id && $row->status === CashAddition::STATUS_ACTIVE,
                    'edit_version' => $this->editVersion($row),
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

    public function update(Request $request, $id)
    {
        $actor = $request->user('api');
        // Use explicit existing edit permission, never grant administrator access.
        if (!$actor || !$actor->hasFeaturePermission('take_edit')) {
            abort(403);
        }
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99', 'regex:/^\\d+(\\.\\d{1,2})?$/'],
            'reason' => 'required|string|max:192',
            'notes' => 'nullable|string|max:4000',
            'edit_reason' => 'required|string|max:1000',
            'edit_version' => 'required|string|size:64',
        ]);

        return DB::transaction(function () use ($actor, $data, $id) {
            $row = CashAddition::lockForUpdate()->findOrFail($id);
            abort_unless($this->canEditCashMovement($actor, $row), 403);
            if ($row->reservation_deposit_id || $row->status !== CashAddition::STATUS_ACTIVE) {
                throw ValidationException::withMessages(['amount' => 'لا يمكن تعديل حركة ملغاة أو مرتبطة بعربون.']);
            }
            if (!hash_equals($this->editVersion($row), $data['edit_version'])) {
                abort(409, 'Cash movement changed. Reload and retry.');
            }
            $before = $this->editSnapshot($row);
            // Never change the cashier, date, reference, direction or sale linkage.
            $row->update([
                'amount' => $data['amount'],
                'reason' => $data['reason'],
                'notes' => $data['notes'] ?? null,
            ]);
            $after = $this->editSnapshot($row->fresh());
            if ($before !== $after) {
                DB::table('cash_addition_edits')->insert([
                    'cash_addition_id' => $row->id,
                    'edited_by' => $actor->id,
                    'before_values' => json_encode($before, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'after_values' => json_encode($after, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'reason' => $data['edit_reason'],
                    'created_at' => now(),
                ]);
            }
            return response()->json(['success' => true]);
        }, 5);
    }

    private function canEditCashMovement(User $actor, CashAddition $row): bool
    {
        return $actor->hasAdminFeatureAccess() || (
            $actor->hasFeaturePermission('take_edit')
            && ((int) $row->user_id === (int) $actor->id || $actor->hasFeaturePermission('record_view'))
        );
    }

    public function editHistory(Request $request, $id)
    {
        $this->authorizeFeatureOr($request, 'cash_additions_admin', 'view', Take::class);
        $actor = $request->user('api');
        $row = CashAddition::whereNull('deleted_at')->findOrFail($id);
        abort_unless($actor->hasAdminFeatureAccess() || (int) $row->user_id === (int) $actor->id || $actor->hasFeaturePermission('record_view'), 403);
        $history = DB::table('cash_addition_edits')
            ->leftJoin('users', 'users.id', '=', 'cash_addition_edits.edited_by')
            ->where('cash_addition_id', $row->id)
            ->orderBy('cash_addition_edits.id')
            ->get(['cash_addition_edits.*', 'users.username as editor_name'])
            ->map(function ($entry) {
                return [
                    'id' => $entry->id,
                    'before' => json_decode($entry->before_values, true),
                    'after' => json_decode($entry->after_values, true),
                    'reason' => $entry->reason,
                    'edited_by' => $entry->edited_by,
                    'editor_name' => $entry->editor_name,
                    'created_at' => $entry->created_at,
                ];
            });
        return response()->json(['history' => $history]);
    }

    private function editSnapshot(CashAddition $row): array
    {
        return [
            'amount' => number_format($row->amount, 2, '.', ''),
            'reason' => $row->reason,
            'notes' => $row->notes,
        ];
    }

    private function editVersion(CashAddition $row): string
    {
        return hash('sha256', json_encode([
            $row->id, $row->status, $row->reservation_deposit_id,
            $this->editSnapshot($row), (string) $row->updated_at,
        ], JSON_THROW_ON_ERROR));
    }

    public function cancel(Request $request, $id)
    {
        $this->authorizeFeatureOr($request, 'cash_additions_admin', 'delete', Take::class);
        $request->validate(['cancel_reason' => 'required']);

        return DB::transaction(function () use ($request, $id) {
            // Serialize cancellation against administrator corrections of the same row.
            $cashAddition = CashAddition::lockForUpdate()->findOrFail($id);
            if ($cashAddition->reservation_deposit_id) {
                throw ValidationException::withMessages(['cancel_reason' => 'هذه الحركة مرتبطة بعربون؛ يتم تعديلها أو إرجاعها من الحجز أو صفحة العربونات.']);
            }
            if ($cashAddition->status !== CashAddition::STATUS_CANCELED) {
                $cashAddition->update([
                    'status' => CashAddition::STATUS_CANCELED,
                    'cancel_reason' => $request->cancel_reason,
                    'canceled_by' => Auth::user()->id,
                    'canceled_at' => Carbon::now(),
                ]);
            }
            return response()->json(['success' => true]);
        }, 5);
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
