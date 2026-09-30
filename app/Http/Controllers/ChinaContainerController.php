<?php

namespace App\Http\Controllers;

use App\Models\ChinaContainer;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChinaContainerController extends BaseController
{
    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        $containers = ChinaContainer::with('creator', 'entries')
            ->withCount('entries')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->search);
                return $query->where(function ($query) use ($search) {
                    $query->where('Ref', 'LIKE', "%{$search}%")
                        ->orWhere('number', 'LIKE', "%{$search}%")
                        ->orWhere('name', 'LIKE', "%{$search}%");
                });
            })
            // The container filter matches its number or its name.
            ->when($request->filled('number'), function ($query) use ($request) {
                $number = trim($request->number);
                return $query->where(function ($query) use ($number) {
                    $query->where('number', 'LIKE', "%{$number}%")
                        ->orWhere('Ref', 'LIKE', "%{$number}%")
                        ->orWhere('name', 'LIKE', "%{$number}%");
                });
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
            ->when($request->filled('category'), function ($query) use ($request) {
                $category = trim($request->category);
                return $query->whereHas('entries', function ($entryQuery) use ($category) {
                    $entryQuery->where('category', 'LIKE', "%{$category}%");
                });
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get()
            ->map(function ($container) {
                return $this->formatContainer($container, false);
            });

        return response()->json(['containers' => $containers]);
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin($request);
        $data = $this->validateContainer($request);

        $container = DB::transaction(function () use ($data) {
            $number = $this->getContainerNumber();
            $container = ChinaContainer::create(array_merge(
                $this->containerAttributes($data, $number),
                ['Ref' => $number, 'created_by' => Auth::id()]
            ));

            $this->syncEntries($container, $data['entries'] ?? []);

            return $container;
        }, 10);

        return response()->json(['success' => true, 'id' => $container->id]);
    }

    public function show(Request $request, $id)
    {
        $this->authorizeAdmin($request);

        $container = ChinaContainer::with('creator', 'entries')->findOrFail($id);

        return response()->json(['container' => $this->formatContainer($container, true)]);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAdmin($request);
        $container = ChinaContainer::findOrFail($id);
        $data = $this->validateContainer($request);

        DB::transaction(function () use ($container, $data) {
            $container->update($this->containerAttributes($data, $container->number ?: $container->Ref));
            $container->entries()->delete();
            $this->syncEntries($container, $data['entries'] ?? []);
        }, 10);

        return response()->json(['success' => true, 'id' => $container->id]);
    }

    public function destroy(Request $request, $id)
    {
        $this->authorizeAdmin($request);
        $container = ChinaContainer::findOrFail($id);

        DB::transaction(function () use ($container) {
            $container->entries()->delete();
            $container->delete();
        }, 10);

        return response()->json(['success' => true]);
    }

    private function validateContainer(Request $request)
    {
        return $request->validate([
            'name' => 'nullable|string|max:192',
            'date' => 'required|date',
            'shipping_worker_name' => 'nullable|string|max:192',
            'expense_factor' => 'nullable|numeric|min:0',
            'approved' => 'nullable|boolean',
            'notes' => 'nullable|string',
            'entries' => 'nullable|array',
            'entries.*.category' => 'nullable|string|max:192',
            'entries.*.quantity' => 'nullable|integer|min:0',
            'entries.*.unit_price_rmb' => 'nullable|numeric|min:0',
            'entries.*.notes' => 'nullable|string',
        ]);
    }

    private function containerAttributes(array $data, $number)
    {
        return [
            'number' => $number,
            'name' => $data['name'] ?? null,
            'date' => $data['date'],
            'shipping_worker_name' => $data['shipping_worker_name'] ?? null,
            'barcode' => $number,
            'rmb_rate' => 0,
            'expense_factor' => $data['expense_factor'] ?? 0.70,
            'approved' => $data['approved'] ?? false,
            'notes' => $data['notes'] ?? null,
        ];
    }

    private function syncEntries(ChinaContainer $container, array $entries)
    {
        foreach ($entries as $entry) {
            if (
                empty($entry['category'])
                && empty($entry['quantity'])
                && empty($entry['unit_price_rmb'])
                && empty($entry['notes'])
            ) {
                continue;
            }

            $container->entries()->create([
                'category' => $entry['category'] ?: 'غير مصنف',
                'quantity' => $entry['quantity'] ?? 0,
                'unit_price_rmb' => $entry['unit_price_rmb'] ?? 0,
                'notes' => $entry['notes'] ?? null,
            ]);
        }
    }

    private function formatContainer(ChinaContainer $container, $withEntries)
    {
        $entries = $withEntries
            ? $container->entries->map(function ($entry) {
                return [
                    'id' => $entry->id,
                    'category' => $entry->category,
                    'quantity' => (int) $entry->quantity,
                    'unit_price_rmb' => (float) $entry->unit_price_rmb,
                    'notes' => $entry->notes,
                ];
            })->values()
            : [];

        return [
            'id' => $container->id,
            'ref' => $container->Ref,
            'number' => $container->number ?: $container->Ref,
            'name' => $container->name,
            'date' => optional($container->date)->format('Y-m-d'),
            'shipping_worker_name' => $container->shipping_worker_name,
            'barcode' => $container->number ?: $container->Ref,
            'rmb_rate' => 0,
            'expense_factor' => (float) $container->expense_factor,
            'approved' => (bool) $container->approved,
            'notes' => $container->notes,
            'entries_count' => $withEntries ? $container->entries->count() : $container->entries_count,
            'entries' => $entries,
            'summary' => $this->summary($container),
            'created_by' => optional($container->creator)->username,
            'created_at' => $container->created_at,
        ];
    }

    private function summary(ChinaContainer $container)
    {
        $entries = $container->relationLoaded('entries') ? $container->entries : $container->entries()->get();

        $expenseFactor = (float) $container->expense_factor;

        $categories = [];
        $totalPieces = 0;
        $totalRmb = 0;
        foreach ($entries as $entry) {
            $qty = (int) $entry->quantity;
            $lineRmb = $qty * (float) $entry->unit_price_rmb;
            $totalPieces += $qty;
            $totalRmb += $lineRmb;

            $category = trim((string) $entry->category);
            if ($category === '') {
                $category = 'غير مصنف';
            }
            if (!isset($categories[$category])) {
                $categories[$category] = ['totalPieces' => 0, 'totalRmb' => 0];
            }
            $categories[$category]['totalPieces'] += $qty;
            $categories[$category]['totalRmb'] += $lineRmb;
        }

        // البنود 8 + 10 + 11: نتيجة كل تصنيف والحسابات بعد المصروف.
        $categoryRows = [];
        foreach ($categories as $name => $totals) {
            $pieces = $totals['totalPieces'];
            $rmbTotal = $totals['totalRmb'];
            $avgUnitRmb = $pieces > 0 ? $rmbTotal / $pieces : 0;              // معدل سعر القطعة RMB
            $unitIlsAfterExpense = $avgUnitRmb * $expenseFactor;              // معدل سعر القطعة بالشيكل بعد المصروف
            $finalCostIls = $pieces * $unitIlsAfterExpense;                   // التكلفة النهائية بالشيكل بعد المصروف

            $categoryRows[] = [
                'name' => $name,
                'totalPieces' => $pieces,
                'totalRmb' => round($rmbTotal, 2),
                'avgUnitRmb' => round($avgUnitRmb, 2),
                'unitPriceIlsAfterExpense' => round($unitIlsAfterExpense, 2),
                'finalCostIlsAfterExpense' => round($finalCostIls, 2),
            ];
        }

        $finalTotalIls = $totalRmb * $expenseFactor;

        return [
            'categoryCount' => count($categories),
            'totalPieces' => $totalPieces,
            'totalRmb' => round($totalRmb, 2),
            'expenseFactor' => round($expenseFactor, 3),
            'finalTotalIls' => round($finalTotalIls, 2),
            'categories' => $categoryRows,
        ];
    }

    private function authorizeAdmin(Request $request)
    {
        if (!$request->user('api') || !$request->user('api')->hasAdminFeatureAccess()) {
            abort(403);
        }
    }

    private function getContainerNumber()
    {
        $last = ChinaContainer::withTrashed()->latest('id')->lockForUpdate()->first();
        return 'CN' . str_pad($last ? $last->id + 1 : 1, 4, '0', STR_PAD_LEFT);
    }
}
