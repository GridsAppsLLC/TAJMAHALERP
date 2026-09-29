<?php

namespace App\Http\Controllers;

use App\Models\ChinaContainerEntry;
use App\Models\ChinaItemCategory;
use Illuminate\Http\Request;

class ChinaItemCategoryController extends BaseController
{
    public function index(Request $request)
    {
        $this->authorizeAdmin($request);
        $this->ensureDefaultCategories();

        $categories = ChinaItemCategory::orderBy('name')
            ->get(['id', 'name']);

        return response()->json(['categories' => $categories]);
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'name' => 'required|string|max:192|unique:china_item_categories,name,NULL,id,deleted_at,NULL',
        ]);

        $category = ChinaItemCategory::create([
            'name' => trim($data['name']),
        ]);

        return response()->json(['success' => true, 'category' => $category]);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAdmin($request);

        $category = ChinaItemCategory::findOrFail($id);
        $oldName = $category->name;

        $data = $request->validate([
            'name' => 'required|string|max:192|unique:china_item_categories,name,' . $category->id . ',id,deleted_at,NULL',
        ]);

        $newName = trim($data['name']);
        $category->update(['name' => $newName]);

        ChinaContainerEntry::where('category', $oldName)->update(['category' => $newName]);

        return response()->json(['success' => true, 'category' => $category]);
    }

    public function destroy(Request $request, $id)
    {
        $this->authorizeAdmin($request);

        ChinaItemCategory::findOrFail($id)->delete();

        return response()->json(['success' => true]);
    }

    private function authorizeAdmin(Request $request)
    {
        if (!$request->user('api') || !$request->user('api')->hasAdminFeatureAccess()) {
            abort(403);
        }
    }

    private function ensureDefaultCategories()
    {
        if (ChinaItemCategory::count() > 0) {
            return;
        }

        foreach ([
            'شال',
            'جاكيت',
            'بلوزة صوف',
            'بنطلون',
            'بلوزة',
            'جرابات',
            'فستان',
            'قميص',
            'تنورة',
            'بيجاما',
            'لانجيري',
            'جاكيت صوف',
        ] as $name) {
            ChinaItemCategory::create(['name' => $name]);
        }
    }
}
