<?php

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CategoryExpenseController extends BaseController
{

    //-------------- Get All Expense Categories ---------------\\

    public function index(Request $request)
    {
        $this->assertCategoryAdmin($request);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType=="none"?'desc':$request->SortType;


        // Check If User Has Permission View  All Records
        $ExpenseCategory = ExpenseCategory::where('deleted_at', '=', null)
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('name', 'LIKE', "%{$request->search}%")
                        ->orWhere('description', 'LIKE', "%{$request->search}%");
                });
            });

        $totalRows = $ExpenseCategory->count();
        $ExpenseCategory = $ExpenseCategory->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        return response()->json([
            'Expenses_category' => $ExpenseCategory,
            'totalRows' => $totalRows,
        ]);

    }

    //-------------- Store New Category ---------------\\

    public function store(Request $request)
    {
        $this->assertCategoryAdmin($request);

        request()->validate([
            'name' => 'required',
        ]);

        ExpenseCategory::create([
            'user_id' => Auth::user()->id,
            'description' => $request['description'],
            'name' => $request['name'],
        ]);

        return response()->json(['success' => true], 200);
    }

    //------------ function show -----------\\

    public function show(Request $request, $id)
    {
        $this->assertCategoryAdmin($request);
        return response()->json(ExpenseCategory::whereNull('deleted_at')->findOrFail($id));
    }

    //-------------- Update Category ---------------\\

    public function update(Request $request, $id)
    {
        $this->assertCategoryAdmin($request);
        $ExpenseCategory = ExpenseCategory::findOrFail($id);


        request()->validate([
            'name' => 'required',
        ]);

        $ExpenseCategory->update([
            'name' => $request['name'],
            'description' => $request['description'],
        ]);

        return response()->json(['success' => true], 200);

    }

    //-------------- Delete Category ---------------\\

    public function destroy(Request $request, $id)
    {
        $this->assertCategoryAdmin($request);
        $ExpenseCategory = ExpenseCategory::findOrFail($id);

        $ExpenseCategory->update([
            'deleted_at' => Carbon::now(),
        ]);

        return response()->json(['success' => true], 200);
    }

    //-------------- Delete by selection  ---------------\\

    public function delete_by_selection(Request $request)
    {
        $this->assertCategoryAdmin($request);
        $selectedIds = $request->selectedIds;

        foreach ($selectedIds as $category_id) {
            $ExpenseCategory = ExpenseCategory::findOrFail($category_id);

            $ExpenseCategory->update([
                'deleted_at' => Carbon::now(),
            ]);
        }
        return response()->json(['success' => true], 200);
    }


    private function assertCategoryAdmin(Request $request): void
    {
        $user = $request->user('api');
        if (!$user || !$user->hasAdminFeatureAccess()) {
            abort(403);
        }
    }
}
