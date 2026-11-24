<?php

namespace App\Http\Controllers;

use App\Models\CashMovementReason;
use App\Models\Take;
use Illuminate\Http\Request;

class CashMovementReasonController extends BaseController
{
    public function index(Request $request)
    {
        $this->authorizeFeatureOr($request, 'cash_additions_admin', 'view', Take::class);

        $query = CashMovementReason::where('deleted_at', '=', null)
            ->orderBy('type')
            ->orderBy('name');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        return response()->json([
            'reasons' => $query->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeFeatureOr($request, 'cash_additions_admin', 'create', Take::class);

        $data = $request->validate([
            'name' => 'required|string|max:192',
            'type' => 'required|in:addition,deduction',
        ]);

        $reason = CashMovementReason::create([
            'name' => trim($data['name']),
            'type' => $data['type'],
            'is_active' => true,
        ]);

        return response()->json(['success' => true, 'reason' => $reason]);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeFeatureOr($request, 'cash_additions_admin', 'update', Take::class);

        $data = $request->validate([
            'name' => 'required|string|max:192',
            'type' => 'required|in:addition,deduction',
        ]);

        $reason = CashMovementReason::where('deleted_at', '=', null)->findOrFail($id);
        $reason->update([
            'name' => trim($data['name']),
            'type' => $data['type'],
        ]);

        return response()->json(['success' => true, 'reason' => $reason]);
    }

    public function destroy(Request $request, $id)
    {
        $this->authorizeFeatureOr($request, 'cash_additions_admin', 'delete', Take::class);

        CashMovementReason::where('deleted_at', '=', null)->findOrFail($id)->delete();

        return response()->json(['success' => true]);
    }
}
