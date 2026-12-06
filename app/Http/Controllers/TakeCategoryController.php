<?php

namespace App\Http\Controllers;

use App\Models\Take;
use App\Models\TakeCategory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TakeCategoryController extends BaseController
{
    public function index(Request $request)
    {
        $this->assertCategoryAdmin($request);

        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField ?: 'id';
        $dir = $request->SortType == "none" ? 'desc' : ($request->SortType ?: 'desc');

        $categories = TakeCategory::where('deleted_at', '=', null)
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('name', 'LIKE', "%{$request->search}%")
                        ->orWhere('description', 'LIKE', "%{$request->search}%");
                });
            });

        $totalRows = $categories->count();
        $categories = $categories->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get()
            ->map(function ($category) {
                $category->can_manage = $this->canManage($category);
                return $category;
            });

        return response()->json([
            'take_categories' => $categories,
            'totalRows' => $totalRows,
        ]);
    }

    public function store(Request $request)
    {
        $this->assertCategoryAdmin($request);

        request()->validate([
            'name' => 'required',
        ]);

        TakeCategory::create([
            'user_id' => Auth::user()->id,
            'name' => $request['name'],
            'description' => $request['description'],
        ]);

        return response()->json(['success' => true], 200);
    }

    public function update(Request $request, $id)
    {
        $this->assertCategoryAdmin($request);

        request()->validate([
            'name' => 'required',
        ]);

        $category = TakeCategory::findOrFail($id);
        $this->checkRecordPermission($request, $category);

        $category->update([
            'name' => $request['name'],
            'description' => $request['description'],
        ]);

        return response()->json(['success' => true], 200);
    }

    public function destroy(Request $request, $id)
    {
        $this->assertCategoryAdmin($request);

        $category = TakeCategory::findOrFail($id);
        $this->checkRecordPermission($request, $category);

        if (Take::where('take_category_id', $id)->where('deleted_at', '=', null)->exists()) {
            return response()->json(['message' => 'category_has_takes'], 422);
        }

        $category->update([
            'deleted_at' => Carbon::now(),
        ]);

        return response()->json(['success' => true], 200);
    }

    public function delete_by_selection(Request $request)
    {
        $this->assertCategoryAdmin($request);

        foreach ($request->selectedIds as $category_id) {
            if (Take::where('take_category_id', $category_id)->where('deleted_at', '=', null)->exists()) {
                continue;
            }

            $category = TakeCategory::findOrFail($category_id);
            // Only administrators can manage categories.
            if (!$this->canManage($category)) {
                continue;
            }
            $category->update([
                'deleted_at' => Carbon::now(),
            ]);
        }

        return response()->json(['success' => true], 200);
    }

    private function checkRecordPermission(Request $request, TakeCategory $category)
    {
        if (!$this->canManage($category)) {
            abort(403);
        }
    }

    private function canManage(TakeCategory $category)
    {
        return Auth::user() && Auth::user()->hasAdminFeatureAccess();
    }

    private function assertCategoryAdmin(Request $request): void
    {
        $user = $request->user('api');
        if (!$user || !$user->hasAdminFeatureAccess()) {
            abort(403);
        }
    }
}
