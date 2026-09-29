<?php

namespace App\Http\Controllers;

use App\Models\CashierDiscrepancyCycle;
use App\Models\CashierDiscrepancyEntry;
use App\Models\User;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CashierDiscrepancyController extends BaseController
{
    private const RESET_PASSWORD = 'Sami5621';

    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        $cycle = $this->currentCycle();
        $query = $this->filteredEntries($request)->where('cycle_id', $cycle->id);
        $totalRows = $query->count();
        $rows = $query->with('creator', 'cashier')->orderBy('date')->orderBy('id')->get();

        return response()->json([
            'cycle' => $this->formatCycle($cycle),
            'entries' => $rows->map(function ($entry) {
                return $this->formatEntry($entry);
            }),
            'totalRows' => $totalRows,
            'totals' => $this->totals($query),
            'cashiers' => $this->cashiers(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin($request);
        $request->validate([
            'cashier_name' => 'nullable|string|max:192',
            'cashier_id' => 'nullable|integer',
            'date' => 'required|date',
            'shift' => 'nullable|in:صباحي,ظهر,مسائي,كامل,اخرى',
            'type' => 'required|in:overage,shortage',
            'amount' => 'required|numeric|min:0.01',
        ]);

        if (!$request->cashier_id && !trim((string) $request->cashier_name)) {
            throw ValidationException::withMessages([
                'cashier_id' => 'اختر الكاشير أو أدخل الاسم.',
            ]);
        }

        $entry = DB::transaction(function () use ($request) {
            $cycle = $this->currentCycle(true);
            $cashier = $request->cashier_id ? User::find($request->cashier_id) : null;
            $signed = $request->type === CashierDiscrepancyEntry::TYPE_SHORTAGE
                ? -abs((float) $request->amount)
                : abs((float) $request->amount);

            $entry = CashierDiscrepancyEntry::create([
                'Ref' => $this->getNumberOrder(),
                'cycle_id' => $cycle->id,
                'cashier_id' => $cashier ? $cashier->id : null,
                'cashier_name' => $cashier ? ($cashier->username ?: trim($cashier->firstname . ' ' . $cashier->lastname)) : trim($request->cashier_name),
                'date' => Carbon::parse($request->date)->toDateString(),
                'shift' => $request->shift,
                'type' => $request->type,
                'amount' => abs((float) $request->amount),
                'signed_amount' => $signed,
                'cash_closing_ref' => $request->cash_closing_ref,
                'notes' => $request->notes,
                'created_by' => Auth::id(),
            ]);

            $this->recalculateCycle($cycle);
            return $entry->fresh();
        }, 10);

        return response()->json(['success' => true, 'id' => $entry->id]);
    }

    public function reverse(Request $request, $id)
    {
        $this->authorizeAdmin($request);
        $request->validate(['reversal_reason' => 'required|string']);

        $reverse = DB::transaction(function () use ($request, $id) {
            $original = CashierDiscrepancyEntry::findOrFail($id);
            if ($original->type === CashierDiscrepancyEntry::TYPE_REVERSAL) {
                throw ValidationException::withMessages(['entry' => 'لا يمكن عكس حركة عكسية.']);
            }
            if (CashierDiscrepancyEntry::where('reversal_of_id', $original->id)->exists()) {
                throw ValidationException::withMessages(['entry' => 'تم عكس هذه الحركة مسبقاً.']);
            }

            $entry = CashierDiscrepancyEntry::create([
                'Ref' => $this->getNumberOrder(),
                'cycle_id' => $original->cycle_id,
                'cashier_id' => $original->cashier_id,
                'cashier_name' => $original->cashier_name,
                'date' => Carbon::now()->toDateString(),
                'shift' => $original->shift,
                'type' => CashierDiscrepancyEntry::TYPE_REVERSAL,
                'amount' => abs($original->signed_amount),
                'signed_amount' => -1 * $original->signed_amount,
                'cash_closing_ref' => $original->cash_closing_ref,
                'notes' => 'عكس حركة ' . $original->Ref,
                'created_by' => Auth::id(),
                'reversal_of_id' => $original->id,
                'reversal_reason' => $request->reversal_reason,
            ]);

            $this->recalculateCycle($original->cycle);
            return $entry;
        }, 10);

        return response()->json(['success' => true, 'id' => $reverse->id]);
    }

    public function closeCycle(Request $request)
    {
        $this->authorizeAdmin($request);
        $request->validate([
            'password' => 'required|string',
        ]);

        if ($request->password !== self::RESET_PASSWORD) {
            throw ValidationException::withMessages([
                'password' => 'كلمة السر غير صحيحة.',
            ]);
        }

        $newCycle = DB::transaction(function () use ($request) {
            $cycle = $this->currentCycle(true);
            $this->recalculateCycle($cycle);
            $cycle->update([
                'status' => CashierDiscrepancyCycle::STATUS_CLOSED,
                'closed_at' => Carbon::now(),
                'closed_by' => Auth::id(),
                'closing_notes' => $request->closing_notes,
            ]);

            return CashierDiscrepancyCycle::create([
                'Ref' => $this->getCycleNumber(),
                'status' => CashierDiscrepancyCycle::STATUS_OPEN,
                'started_at' => Carbon::now(),
            ]);
        }, 10);

        return response()->json(['success' => true, 'cycle_id' => $newCycle->id]);
    }

    public function archive(Request $request)
    {
        $this->authorizeAdmin($request);

        $cycles = CashierDiscrepancyCycle::with('closer')
            ->where('status', CashierDiscrepancyCycle::STATUS_CLOSED)
            ->orderByDesc('closed_at')
            ->get()
            ->map(function ($cycle) {
                return $this->formatCycle($cycle);
            });

        return response()->json(['cycles' => $cycles]);
    }

    public function report(Request $request)
    {
        $this->authorizeAdmin($request);
        $rows = $this->filteredEntries($request)
            ->select('cashier_name')
            ->selectRaw("SUM(CASE WHEN signed_amount > 0 THEN signed_amount ELSE 0 END) as total_overage")
            ->selectRaw("SUM(CASE WHEN signed_amount < 0 THEN signed_amount ELSE 0 END) as total_shortage")
            ->selectRaw("SUM(signed_amount) as net_total")
            ->groupBy('cashier_name')
            ->orderBy('cashier_name')
            ->get();

        return response()->json(['rows' => $rows]);
    }

    private function filteredEntries(Request $request)
    {
        return CashierDiscrepancyEntry::query()
            ->when($request->filled('cashier'), function ($query) use ($request) {
                $search = trim($request->cashier);
                return $query->where('cashier_name', 'LIKE', "%{$search}%");
            })
            ->when($request->filled('type'), function ($query) use ($request) {
                return $query->where('type', $request->type);
            })
            ->when($request->filled('date'), function ($query) use ($request) {
                return $query->whereDate('date', $request->date);
            })
            ->when($request->filled('date_from'), function ($query) use ($request) {
                return $query->whereDate('date', '>=', $request->date_from);
            })
            ->when($request->filled('date_to'), function ($query) use ($request) {
                return $query->whereDate('date', '<=', $request->date_to);
            })
            ->when($request->filled('month'), function ($query) use ($request) {
                return $query->whereBetween('date', [
                    Carbon::parse($request->month)->startOfMonth()->toDateString(),
                    Carbon::parse($request->month)->endOfMonth()->toDateString(),
                ]);
            })
            ->when($request->filled('amount'), function ($query) use ($request) {
                return $query->where('amount', $request->amount);
            });
    }

    private function totals($query)
    {
        $rows = (clone $query)->get();
        return [
            'total_overage' => $rows->where('signed_amount', '>', 0)->sum('signed_amount'),
            'total_shortage' => $rows->where('signed_amount', '<', 0)->sum('signed_amount'),
            'net_total' => $rows->sum('signed_amount'),
        ];
    }

    private function recalculateCycle(CashierDiscrepancyCycle $cycle)
    {
        $balance = 0;
        $entries = $cycle->entries()->orderBy('date')->orderBy('id')->get();
        foreach ($entries as $entry) {
            $balance += $entry->signed_amount;
            $entry->update(['balance_after' => $balance]);
        }

        $cycle->update([
            'total_overage' => $entries->where('signed_amount', '>', 0)->sum('signed_amount'),
            'total_shortage' => $entries->where('signed_amount', '<', 0)->sum('signed_amount'),
            'net_total' => $balance,
        ]);
    }

    private function currentCycle($lock = false)
    {
        $query = CashierDiscrepancyCycle::where('status', CashierDiscrepancyCycle::STATUS_OPEN);
        if ($lock) {
            $query->lockForUpdate();
        }
        $cycle = $query->first();
        if ($cycle) {
            return $cycle;
        }
        return CashierDiscrepancyCycle::create([
            'Ref' => $this->getCycleNumber(),
            'status' => CashierDiscrepancyCycle::STATUS_OPEN,
            'started_at' => Carbon::now(),
        ]);
    }

    private function cashiers()
    {
        return User::where('deleted_at', '=', null)
            ->where('statut', 1)
            ->orderBy('username')
            ->get(['id', 'username', 'firstname', 'lastname']);
    }

    private function formatEntry(CashierDiscrepancyEntry $entry)
    {
        return [
            'id' => $entry->id,
            'Ref' => $entry->Ref,
            'cashier_name' => $entry->cashier_name,
            'date' => $entry->date ? $entry->date->format('Y-m-d') : null,
            'shift' => $entry->shift,
            'type' => $entry->type,
            'amount' => number_format($entry->amount, 2, '.', ''),
            'signed_amount' => number_format($entry->signed_amount, 2, '.', ''),
            'balance_after' => number_format($entry->balance_after, 2, '.', ''),
            'cash_closing_ref' => $entry->cash_closing_ref,
            'notes' => $entry->notes,
            'created_by_name' => optional($entry->creator)->username,
            'reversal_of_id' => $entry->reversal_of_id,
            'reversal_reason' => $entry->reversal_reason,
            'created_at' => $entry->created_at,
        ];
    }

    private function formatCycle(CashierDiscrepancyCycle $cycle)
    {
        return [
            'id' => $cycle->id,
            'Ref' => $cycle->Ref,
            'status' => $cycle->status,
            'started_at' => $cycle->started_at,
            'closed_at' => $cycle->closed_at,
            'closed_by_name' => optional($cycle->closer)->username,
            'total_overage' => number_format($cycle->total_overage, 2, '.', ''),
            'total_shortage' => number_format($cycle->total_shortage, 2, '.', ''),
            'net_total' => number_format($cycle->net_total, 2, '.', ''),
            'closing_notes' => $cycle->closing_notes,
        ];
    }

    private function authorizeAdmin(Request $request)
    {
        if (!$request->user('api') || !$request->user('api')->hasAdminFeatureAccess()) {
            abort(403);
        }
    }

    private function getNumberOrder()
    {
        $last = CashierDiscrepancyEntry::latest('id')->first();
        return 'CD_' . str_pad($last ? $last->id + 1 : 1, 6, '0', STR_PAD_LEFT);
    }

    private function getCycleNumber()
    {
        $last = CashierDiscrepancyCycle::latest('id')->first();
        return 'CDC_' . str_pad($last ? $last->id + 1 : 1, 6, '0', STR_PAD_LEFT);
    }
}
