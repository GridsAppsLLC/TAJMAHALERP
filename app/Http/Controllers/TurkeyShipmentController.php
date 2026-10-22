<?php

namespace App\Http\Controllers;

use App\Models\EmployeeWageEntry;
use App\Models\TurkeyShipment;
use App\Models\TurkeyShipmentCompany;
use App\Services\EmployeeWageService;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TurkeyShipmentController extends BaseController
{
    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        $shipments = TurkeyShipment::with('creator')
            ->with('companies')
            ->withCount('companies')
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
            ->when($request->filled('company'), function ($query) use ($request) {
                $company = trim($request->company);
                return $query->whereHas('companies', function ($companyQuery) use ($company) {
                    $companyQuery->where('name', 'LIKE', "%{$company}%");
                });
            })
            ->when($request->filled('total_purchases_min'), function ($query) use ($request) {
                $query->whereRaw(
                    '(select coalesce(sum(purchases_usd), 0) from turkey_shipment_companies where turkey_shipment_companies.turkey_shipment_id = turkey_shipments.id and turkey_shipment_companies.deleted_at is null) >= ?',
                    [$request->total_purchases_min]
                );
            })
            ->when($request->filled('total_purchases_max'), function ($query) use ($request) {
                $query->whereRaw(
                    '(select coalesce(sum(purchases_usd), 0) from turkey_shipment_companies where turkey_shipment_companies.turkey_shipment_id = turkey_shipments.id and turkey_shipment_companies.deleted_at is null) <= ?',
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

        $shipment = DB::transaction(function () use ($data, $request) {
            $shipment = TurkeyShipment::create(array_merge(
                $this->shipmentAttributes($data),
                ['Ref' => $this->getShipmentNumber(), 'created_by' => Auth::id()]
            ));

            $this->syncCompanies($shipment, $data['companies'] ?? []);
            $this->syncTransfers($shipment, $data['transfers'] ?? []);
            $this->syncWorkerWage($shipment);

            return $shipment;
        }, 10);

        return response()->json(['success' => true, 'id' => $shipment->id]);
    }

    public function show(Request $request, $id)
    {
        $this->authorizeAdmin($request);

        $shipment = TurkeyShipment::with('creator', 'companies', 'transfers')->findOrFail($id);

        return response()->json(['shipment' => $this->formatShipment($shipment, true)]);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAdmin($request);
        $shipment = TurkeyShipment::findOrFail($id);
        $data = $this->validateShipment($request);

        DB::transaction(function () use ($shipment, $data) {
            $shipment->update($this->shipmentAttributes($data));
            $shipment->companies()->delete();
            $this->syncCompanies($shipment, $data['companies'] ?? []);
            $shipment->transfers()->delete();
            $this->syncTransfers($shipment, $data['transfers'] ?? []);
            $this->syncWorkerWage($shipment);
        }, 10);

        return response()->json(['success' => true, 'id' => $shipment->id]);
    }

    public function destroy(Request $request, $id)
    {
        $this->authorizeAdmin($request);
        $shipment = TurkeyShipment::findOrFail($id);

        DB::transaction(function () use ($shipment) {
            $this->reverseWorkerWage($shipment, 'حذف شحنة تركيا ' . $shipment->Ref);
            $shipment->companies()->delete();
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
            'packages' => 'nullable|integer|min:0',
            'exchange_rate' => 'nullable|numeric|min:0',
            'bank_fees_usd' => 'nullable|numeric|min:0',
            'local_transport_ils' => 'nullable|numeric|min:0',
            'external_transport_ils' => 'nullable|numeric|min:0',
            'previous_shipping_balance_usd' => 'nullable|numeric',
            'remaining_shipping_transfer_usd' => 'nullable|numeric',
            'notes' => 'nullable|string',
            'companies' => 'required|array|min:1',
            'companies.*.name' => 'required|string|max:192',
            'companies.*.purchases_usd' => 'nullable|numeric|min:0',
            'companies.*.high_price_pieces' => 'nullable|integer|min:0',
            'companies.*.low_price_pieces' => 'nullable|integer|min:0',
            'transfers' => 'nullable|array',
            'transfers.*.date' => 'nullable|date',
            'transfers.*.amount_usd' => 'required|numeric|gt:0',
            'transfers.*.exchange_rate' => 'required|numeric|gt:0',
            'transfers.*.notes' => 'nullable|string|max:192',
        ], [
            'transfers.*.amount_usd.*' => 'مبلغ الحوالة يجب أن يكون أكبر من صفر.',
            'transfers.*.exchange_rate.*' => 'سعر صرف الحوالة يجب أن يكون أكبر من صفر.',
        ]);
    }

    private function shipmentAttributes(array $data)
    {
        return [
            'date' => $data['date'],
            'shipping_worker_name' => $data['shipping_worker_name'] ?? null,
            'packages' => $data['packages'] ?? 0,
            // With transfers, the rate before expenses is their weighted average, not a typed value.
            'exchange_rate' => !empty($data['transfers'])
                ? $this->weightedExchangeRate($data['transfers'])
                : ($data['exchange_rate'] ?? 0),
            'bank_fees_usd' => $data['bank_fees_usd'] ?? 0,
            'local_transport_ils' => $data['local_transport_ils'] ?? 0,
            'external_transport_ils' => $data['external_transport_ils'] ?? 0,
            'previous_shipping_balance_usd' => $data['previous_shipping_balance_usd'] ?? 0,
            'remaining_shipping_transfer_usd' => $data['remaining_shipping_transfer_usd'] ?? 0,
            'notes' => $data['notes'] ?? null,
        ];
    }

    private function syncCompanies(TurkeyShipment $shipment, array $companies)
    {
        foreach ($companies as $company) {
            $shipment->companies()->create([
                'name' => $company['name'],
                'purchases_usd' => $company['purchases_usd'] ?? 0,
                'high_price_pieces' => $company['high_price_pieces'] ?? 0,
                'low_price_pieces' => $company['low_price_pieces'] ?? 0,
            ]);
        }
    }

    private function syncTransfers(TurkeyShipment $shipment, array $transfers)
    {
        foreach ($transfers as $transfer) {
            $shipment->transfers()->create([
                'date' => $transfer['date'] ?? null,
                'amount_usd' => $transfer['amount_usd'],
                'exchange_rate' => $transfer['exchange_rate'],
                'notes' => $transfer['notes'] ?? null,
            ]);
        }
    }

    // The worker's fee for this shipment, in dollars, goes to the worker's wage account.
    private function syncWorkerWage(TurkeyShipment $shipment)
    {
        $shipment->unsetRelation('companies');
        $summary = $this->summary($shipment);

        $entryId = app(EmployeeWageService::class)->syncShipmentFee(
            $shipment->employee_wage_entry_id,
            $shipment->shipping_worker_name,
            $summary['workerFeesUsd'],
            EmployeeWageEntry::CURRENCY_USD,
            $shipment->date,
            'أجرة شحن تركيا ' . $shipment->Ref . ' بالدولار $: ' . $summary['totalHighPieces'] . ' قطعة × 0.15 + ' . $summary['totalLowPieces'] . ' قطعة × 0.075',
            'تعديل شحنة تركيا ' . $shipment->Ref
        );
        $shipment->update(['employee_wage_entry_id' => $entryId]);
    }

    private function reverseWorkerWage(TurkeyShipment $shipment, $reason)
    {
        app(EmployeeWageService::class)->reverseShipmentFee($shipment->employee_wage_entry_id, $reason);
    }

    // Σ(amount × rate) / Σ(amount): the shekels actually paid per dollar across all transfers.
    private function weightedExchangeRate($transfers)
    {
        $totalUsd = 0;
        $totalIls = 0;
        foreach ($transfers as $transfer) {
            $totalUsd += (float) $transfer['amount_usd'];
            $totalIls += (float) $transfer['amount_usd'] * (float) $transfer['exchange_rate'];
        }

        return $totalUsd > 0 ? round($totalIls / $totalUsd, 3) : 0;
    }

    private function formatShipment(TurkeyShipment $shipment, $withCompanies)
    {
        $companies = $withCompanies
            ? $shipment->companies->map(function ($company) {
                return [
                    'id' => $company->id,
                    'name' => $company->name,
                    'purchases_usd' => (float) $company->purchases_usd,
                    'high_price_pieces' => (int) $company->high_price_pieces,
                    'low_price_pieces' => (int) $company->low_price_pieces,
                ];
            })->values()
            : [];
        $transfers = $withCompanies
            ? $shipment->transfers->map(function ($transfer) {
                return [
                    'id' => $transfer->id,
                    'date' => optional($transfer->date)->format('Y-m-d'),
                    'amount_usd' => (float) $transfer->amount_usd,
                    'exchange_rate' => (float) $transfer->exchange_rate,
                    'notes' => $transfer->notes,
                ];
            })->values()
            : [];

        return [
            'id' => $shipment->id,
            'ref' => $shipment->Ref,
            'date' => optional($shipment->date)->format('Y-m-d'),
            'shipping_worker_name' => $shipment->shipping_worker_name,
            'packages' => (int) $shipment->packages,
            'exchange_rate' => (float) $shipment->exchange_rate,
            'bank_fees_usd' => (float) $shipment->bank_fees_usd,
            'local_transport_ils' => (float) $shipment->local_transport_ils,
            'external_transport_ils' => (float) $shipment->external_transport_ils,
            'previous_shipping_balance_usd' => (float) $shipment->previous_shipping_balance_usd,
            'remaining_shipping_transfer_usd' => (float) $shipment->remaining_shipping_transfer_usd,
            'notes' => $shipment->notes,
            'companies_count' => $withCompanies ? $shipment->companies->count() : $shipment->companies_count,
            'companies' => $companies,
            'transfers' => $transfers,
            'summary' => $this->summary($shipment),
            'created_by' => optional($shipment->creator)->username,
            'created_at' => $shipment->created_at,
        ];
    }

    private function summary(TurkeyShipment $shipment)
    {
        $companies = $shipment->relationLoaded('companies') ? $shipment->companies : $shipment->companies()->get();

        $totalPurchasesUsd = (float) $companies->sum('purchases_usd');
        $totalHighPieces = (int) $companies->sum('high_price_pieces');
        $totalLowPieces = (int) $companies->sum('low_price_pieces');
        $totalPieces = $totalHighPieces + $totalLowPieces;

        $workerFeesUsd = ($totalHighPieces * 0.15) + ($totalLowPieces * 0.075);
        $transportIls = (float) $shipment->local_transport_ils + (float) $shipment->external_transport_ils;
        $rate = (float) $shipment->exchange_rate;
        $transportUsd = $rate > 0 ? $transportIls / $rate : 0;
        $totalExpensesUsd = $workerFeesUsd + (float) $shipment->bank_fees_usd + $transportUsd;
        $expensesRate = $totalPurchasesUsd > 0 ? $totalExpensesUsd / $totalPurchasesUsd : 0;
        $exchangeRateAfterExpenses = $rate + ($expensesRate * $rate);

        return [
            'companies' => $companies->count(),
            'totalPurchasesUsd' => round($totalPurchasesUsd, 2),
            'totalHighPieces' => $totalHighPieces,
            'totalLowPieces' => $totalLowPieces,
            'totalPieces' => $totalPieces,
            'workerFeesUsd' => round($workerFeesUsd, 2),
            'transportIls' => round($transportIls, 2),
            'transportUsd' => round($transportUsd, 2),
            'totalExpensesUsd' => round($totalExpensesUsd, 2),
            'expensesRate' => round($expensesRate, 4),
            'exchangeRateAfterExpenses' => round($exchangeRateAfterExpenses, 3),
        ];
    }

    private function authorizeAdmin(Request $request)
    {
        if (!$request->user('api') || !$request->user('api')->hasAdminFeatureAccess()) {
            abort(403);
        }
    }

    private function getShipmentNumber()
    {
        $last = TurkeyShipment::withTrashed()->latest('id')->first();
        return 'TSH_' . str_pad($last ? $last->id + 1 : 1, 4, '0', STR_PAD_LEFT);
    }
}
