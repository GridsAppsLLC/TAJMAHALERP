<?php

namespace App\Http\Controllers;

use App\Models\EmployeeWageEntry;
use App\Models\JordanShipment;
use App\Services\EmployeeWageService;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class JordanShipmentController extends BaseController
{
    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        $shipments = JordanShipment::with('creator', 'suppliers', 'transfers')
            ->withCount('suppliers')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->search);
                return $query->where('Ref', 'LIKE', "%{$search}%");
            })
            ->when($request->filled('ref'), function ($query) use ($request) {
                $ref = trim($request->ref);
                return $query->where('Ref', 'LIKE', "%{$ref}%");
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
            ->when($request->filled('supplier'), function ($query) use ($request) {
                $supplier = trim($request->supplier);
                return $query->whereHas('suppliers', function ($supplierQuery) use ($supplier) {
                    $supplierQuery->where('name', 'LIKE', "%{$supplier}%");
                });
            })
            ->when($request->filled('total_purchases_min'), function ($query) use ($request) {
                return $query->whereRaw(
                    '(select coalesce(sum(purchases_jod), 0) from jordan_shipment_suppliers where jordan_shipment_suppliers.jordan_shipment_id = jordan_shipments.id and jordan_shipment_suppliers.deleted_at is null) >= ?',
                    [$request->total_purchases_min]
                );
            })
            ->when($request->filled('total_purchases_max'), function ($query) use ($request) {
                return $query->whereRaw(
                    '(select coalesce(sum(purchases_jod), 0) from jordan_shipment_suppliers where jordan_shipment_suppliers.jordan_shipment_id = jordan_shipments.id and jordan_shipment_suppliers.deleted_at is null) <= ?',
                    [$request->total_purchases_max]
                );
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get()
            ->map(function ($shipment) {
                return $this->formatShipment($shipment, false);
            });

        return response()->json(['shipments' => $shipments]);
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin($request);
        $data = $this->validateShipment($request);

        $shipment = DB::transaction(function () use ($data) {
            $shipment = JordanShipment::create(array_merge(
                $this->shipmentAttributes($data),
                ['Ref' => $this->getShipmentNumber(), 'created_by' => Auth::id()]
            ));

            $this->syncSuppliers($shipment, $data['suppliers'] ?? []);
            $this->syncTransfers($shipment, $data['transfers'] ?? []);
            $this->syncWorkerWage($shipment);

            return $shipment;
        }, 10);

        return response()->json(['success' => true, 'id' => $shipment->id]);
    }

    public function show(Request $request, $id)
    {
        $this->authorizeAdmin($request);

        $shipment = JordanShipment::with('creator', 'suppliers', 'transfers')->findOrFail($id);

        return response()->json(['shipment' => $this->formatShipment($shipment, true)]);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAdmin($request);
        $shipment = JordanShipment::findOrFail($id);
        $data = $this->validateShipment($request);

        DB::transaction(function () use ($shipment, $data) {
            $shipment->update($this->shipmentAttributes($data));
            $shipment->suppliers()->delete();
            $shipment->transfers()->delete();
            $this->syncSuppliers($shipment, $data['suppliers'] ?? []);
            $this->syncTransfers($shipment, $data['transfers'] ?? []);
            $this->syncWorkerWage($shipment);
        }, 10);

        return response()->json(['success' => true, 'id' => $shipment->id]);
    }

    public function destroy(Request $request, $id)
    {
        $this->authorizeAdmin($request);
        $shipment = JordanShipment::findOrFail($id);

        DB::transaction(function () use ($shipment) {
            app(EmployeeWageService::class)->reverseShipmentFee(
                $shipment->employee_wage_entry_id,
                'حذف شحنة الأردن ' . $shipment->Ref
            );
            $shipment->suppliers()->delete();
            $shipment->transfers()->delete();
            $shipment->delete();
        }, 10);

        return response()->json(['success' => true]);
    }

    private function validateShipment(Request $request)
    {
        return $request->validate([
            'ref' => 'nullable|string|max:192',
            'date' => 'required|date',
            'shipping_worker_name' => 'nullable|string|max:192',
            'status' => 'nullable|in:draft,approved',
            'exchange_rate' => 'nullable|numeric|min:0',
            'first_class_shipping_rate' => 'nullable|numeric|min:0',
            'second_class_shipping_rate' => 'nullable|numeric|min:0',
            'transfer_fees_jod' => 'nullable|numeric|min:0',
            'shopper_rate' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'suppliers' => 'required|array|min:1',
            'suppliers.*.name' => 'required|string|max:192',
            'suppliers.*.purchases_jod' => 'nullable|numeric|min:0',
            'suppliers.*.first_class_pieces' => 'nullable|integer|min:0',
            'suppliers.*.second_class_pieces' => 'nullable|integer|min:0',
            'transfers' => 'nullable|array',
            'transfers.*.amount_jod' => 'nullable|numeric|min:0',
            'transfers.*.paid_nis' => 'nullable|numeric|min:0',
        ]);
    }

    private function shipmentAttributes(array $data)
    {
        $exchangeRate = $this->effectiveExchangeRateFromRows($data['transfers'] ?? []);

        return [
            'date' => $data['date'],
            'shipping_worker_name' => $data['shipping_worker_name'] ?? null,
            'status' => $data['status'] ?? 'draft',
            'exchange_rate' => $exchangeRate > 0 ? $exchangeRate : ($data['exchange_rate'] ?? 0),
            'first_class_shipping_rate' => $data['first_class_shipping_rate'] ?? 0,
            'second_class_shipping_rate' => $data['second_class_shipping_rate'] ?? 0,
            'transfer_fees_jod' => $data['transfer_fees_jod'] ?? 0,
            'shopper_rate' => array_key_exists('shopper_rate', $data) ? $data['shopper_rate'] : 0.10,
            'notes' => $data['notes'] ?? null,
        ];
    }

    private function syncSuppliers(JordanShipment $shipment, array $suppliers)
    {
        foreach ($suppliers as $supplier) {
            $shipment->suppliers()->create([
                'name' => $supplier['name'],
                'purchases_jod' => $supplier['purchases_jod'] ?? 0,
                'first_class_pieces' => $supplier['first_class_pieces'] ?? 0,
                'second_class_pieces' => $supplier['second_class_pieces'] ?? 0,
            ]);
        }
    }

    private function syncTransfers(JordanShipment $shipment, array $transfers)
    {
        foreach ($this->transferRows($transfers) as $transfer) {
            $shipment->transfers()->create($transfer);
        }
    }

    // The shopper's commission for this shipment, in dinars, goes to the shipping worker's wage account.
    private function syncWorkerWage(JordanShipment $shipment)
    {
        $shipment->unsetRelation('suppliers');
        $shipment->unsetRelation('transfers');
        $summary = $this->summary($shipment);

        $entryId = app(EmployeeWageService::class)->syncShipmentFee(
            $shipment->employee_wage_entry_id,
            $shipment->shipping_worker_name,
            $summary['shopperFeesJod'],
            EmployeeWageEntry::CURRENCY_JOD,
            $shipment->date,
            'نسبة المتسوق شحنة الأردن ' . $shipment->Ref . ' بالدينار: ' . number_format($summary['totalPurchasesJod'], 2) . ' × ' . round((float) $shipment->shopper_rate * 100, 2) . '%',
            'تعديل شحنة الأردن ' . $shipment->Ref
        );
        $shipment->update(['employee_wage_entry_id' => $entryId]);
    }

    private function formatShipment(JordanShipment $shipment, $withSuppliers)
    {
        $suppliers = $withSuppliers
            ? $shipment->suppliers->map(function ($supplier) {
                return [
                    'id' => $supplier->id,
                    'name' => $supplier->name,
                    'purchases_jod' => (float) $supplier->purchases_jod,
                    'first_class_pieces' => (int) $supplier->first_class_pieces,
                    'second_class_pieces' => (int) $supplier->second_class_pieces,
                ];
            })->values()
            : [];

        $transfers = $withSuppliers
            ? $shipment->transfers->map(function ($transfer) {
                $amountJod = (float) $transfer->amount_jod;
                $paidNis = (float) $transfer->paid_nis;

                return [
                    'id' => $transfer->id,
                    'amount_jod' => $amountJod,
                    'paid_nis' => $paidNis,
                    'exchange_rate' => $amountJod > 0 ? round($paidNis / $amountJod, 3) : 0,
                ];
            })->values()
            : [];

        return [
            'id' => $shipment->id,
            'ref' => $shipment->Ref,
            'date' => optional($shipment->date)->format('Y-m-d'),
            'shipping_worker_name' => $shipment->shipping_worker_name,
            'status' => $shipment->status,
            'exchange_rate' => (float) $shipment->exchange_rate,
            'first_class_shipping_rate' => (float) $shipment->first_class_shipping_rate,
            'second_class_shipping_rate' => (float) $shipment->second_class_shipping_rate,
            'transfer_fees_jod' => (float) $shipment->transfer_fees_jod,
            'shopper_rate' => (float) $shipment->shopper_rate,
            'notes' => $shipment->notes,
            'suppliers_count' => $withSuppliers ? $shipment->suppliers->count() : $shipment->suppliers_count,
            'suppliers' => $suppliers,
            'transfers' => $transfers,
            'summary' => $this->summary($shipment),
            'created_by' => optional($shipment->creator)->username,
            'created_at' => $shipment->created_at,
        ];
    }

    private function summary(JordanShipment $shipment)
    {
        $suppliers = $shipment->relationLoaded('suppliers') ? $shipment->suppliers : $shipment->suppliers()->get();
        $transfers = $shipment->relationLoaded('transfers') ? $shipment->transfers : $shipment->transfers()->get();

        $totalPurchasesJod = (float) $suppliers->sum('purchases_jod');
        $totalFirstClassPieces = (int) $suppliers->sum('first_class_pieces');
        $totalSecondClassPieces = (int) $suppliers->sum('second_class_pieces');
        $totalPieces = $totalFirstClassPieces + $totalSecondClassPieces;
        $transferTotalJod = (float) $transfers->sum('amount_jod');
        $transferTotalNis = (float) $transfers->sum('paid_nis');
        $rate = $transferTotalJod > 0 ? $transferTotalNis / $transferTotalJod : (float) $shipment->exchange_rate;

        $shopperFeesJod = $totalPurchasesJod * (float) $shipment->shopper_rate;
        $firstClassShippingJod = $totalFirstClassPieces * (float) $shipment->first_class_shipping_rate;
        $secondClassShippingJod = $totalSecondClassPieces * (float) $shipment->second_class_shipping_rate;
        $totalShippingJod = $firstClassShippingJod + $secondClassShippingJod;
        $totalExpensesJod = $shopperFeesJod + (float) $shipment->transfer_fees_jod + $totalShippingJod;
        $expensesRate = $totalPurchasesJod > 0 ? $totalExpensesJod / $totalPurchasesJod : 0;
        $exchangeRateAfterExpenses = $rate + ($expensesRate * $rate);

        return [
            'suppliers' => $suppliers->count(),
            'totalPurchasesJod' => round($totalPurchasesJod, 2),
            'totalFirstClassPieces' => $totalFirstClassPieces,
            'totalSecondClassPieces' => $totalSecondClassPieces,
            'totalPieces' => $totalPieces,
            'shopperFeesJod' => round($shopperFeesJod, 2),
            'firstClassShippingJod' => round($firstClassShippingJod, 2),
            'secondClassShippingJod' => round($secondClassShippingJod, 2),
            'totalShippingJod' => round($totalShippingJod, 2),
            'totalExpensesJod' => round($totalExpensesJod, 2),
            'expensesRate' => round($expensesRate, 4),
            'transferTotalJod' => round($transferTotalJod, 2),
            'transferTotalNis' => round($transferTotalNis, 2),
            'weightedExchangeRate' => round($rate, 3),
            'exchangeRateAfterExpenses' => round($exchangeRateAfterExpenses, 3),
        ];
    }

    private function transferRows(array $transfers)
    {
        return collect($transfers)
            ->map(function ($transfer) {
                return [
                    'amount_jod' => $transfer['amount_jod'] ?? 0,
                    'paid_nis' => $transfer['paid_nis'] ?? 0,
                ];
            })
            ->filter(function ($transfer) {
                return (float) $transfer['amount_jod'] > 0 || (float) $transfer['paid_nis'] > 0;
            })
            ->values()
            ->all();
    }

    private function effectiveExchangeRateFromRows(array $transfers)
    {
        $rows = collect($this->transferRows($transfers));
        $totalJod = (float) $rows->sum('amount_jod');

        if ($totalJod <= 0) {
            return 0;
        }

        return (float) $rows->sum('paid_nis') / $totalJod;
    }

    private function authorizeAdmin(Request $request)
    {
        if (!$request->user('api') || !$request->user('api')->hasAdminFeatureAccess()) {
            abort(403);
        }
    }

    private function getShipmentNumber()
    {
        $last = JordanShipment::withTrashed()->latest('id')->first();
        return 'JSH_' . str_pad($last ? $last->id + 1 : 1, 4, '0', STR_PAD_LEFT);
    }
}
