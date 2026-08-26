<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\SubCategory;
use App\Models\SubSubCategory;
use App\utils\helpers;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SubSubCategorieController extends BaseController
{

    //-------------- Get All SubSubCategories ---------------\\

    public function index(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', Category::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType=="none"?'desc':$request->SortType;

        $helpers = new helpers();

        $sub_sub_categories = SubSubCategory::with('sub_category')->where('deleted_at', '=', null)

        // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('name', 'LIKE', "%{$request->search}%")
                        ->orWhere('code', 'LIKE', "%{$request->search}%");
                });
            });
        $totalRows = $sub_sub_categories->count();
        $sub_sub_categories = $sub_sub_categories->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();
        $sub_categories = SubCategory::where('deleted_at', null)->get(['id', 'name']);


        return response()->json([
            'sub_categories' => $sub_categories,
            'sub_sub_categories' => $sub_sub_categories,
            'totalRows' => $totalRows,
        ]);
    }

    //-------------- Store New Category ---------------\\

    public function store(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'create', Category::class);

        request()->validate([
            'name' => 'required',
            'code' => 'required',
            'sub_category_id' => 'required',
        ]);

        SubSubCategory::create([
            'code' => $request['code'],
            'name' => $request['name'],
            'sub_category_id' => $request['sub_category_id'],
        ]);
        return response()->json(['success' => true]);
    }

     //------------ function show -----------\\

    public function show($id){
        //

    }

    //-------------- Update Category ---------------\\

    public function update(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'update', Category::class);

        request()->validate([
            'name' => 'required',
            'code' => 'required',
            'sub_category_id' => 'required'
        ]);

        SubSubCategory::whereId($id)->update([
            'code' => $request['code'],
            'name' => $request['name'],
            'sub_category_id' => $request['sub_category_id'],
        ]);
        return response()->json(['success' => true]);

    }

    //-------------- Remove Category ---------------\\

    public function destroy(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'delete', Category::class);

        SubSubCategory::whereId($id)->update([
            'deleted_at' => Carbon::now(),
        ]);
        return response()->json(['success' => true]);
    }

    //-------------- Delete by selection  ---------------\\

    public function delete_by_selection(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'delete', Category::class);
        $selectedIds = $request->selectedIds;

        foreach ($selectedIds as $sub_sub_category_id) {
            SubSubCategory::whereId($sub_sub_category_id)->update([
                'deleted_at' => Carbon::now(),
            ]);
        }

        return response()->json(['success' => true]);
    }



}
