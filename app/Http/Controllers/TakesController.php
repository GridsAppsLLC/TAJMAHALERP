<?php

namespace App\Http\Controllers;

use App\Exports\TakeExport;
use App\Models\Take;
use App\Models\TakeCategory;
use App\Models\Role;
use App\Models\Warehouse;
use App\utils\helpers;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class TakesController extends BaseController
{

    //-------------- Show All  Takes -----------\\

    public function index(request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', Take::class);

        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType == "none" ? 'desc' : $request->SortType;

        $helpers = new helpers();
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        // Filter fields With Params to retrieve
        $columns = array(0 => 'Ref', 1 => 'warehouse_id', 2 => 'take_category_id');
        $param = array(0 => 'like', 1 => '=', 2 => '=');
        $data = array();

        // Check If User Has Permission View  All Records
        $Takes = Take::with('warehouse', 'take_category')
            ->where('deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            });

        //Multiple Filter
        $Filtred = $helpers->filter($Takes, $columns, $param, $request)
            //Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('date', 'LIKE', "%{$request->search}%")
                        ->orWhere('details', 'LIKE', "%{$request->search}%")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('take_category', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });


        //start filter between date
        if ($request->date_from && $request->date_to)
            $Filtred = $Filtred->whereBetween('date', [$request->date_from, $request->date_to]);
        //end filter between dat

        $totalRows = $Filtred->count();
        $Takes = $Filtred->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        foreach ($Takes as $Take) {

            $item['id'] = $Take->id;
            $item['date'] = $Take->date;
            $item['Ref'] = $Take->Ref;
            $item['details'] = $Take->details;
            $item['amount'] = $Take->amount;
            $item['warehouse_name'] = $Take['warehouse']->name;
            $item['take_category_name'] = $Take['take_category'] ? $Take['take_category']->name : '';
            $data[] = $item;
        }

        $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
        $take_categories = $this->getVisibleTakeCategories();
        $total_amount = $Filtred->sum('amount');

        return response()->json([
            'takes' => $data,
            'warehouses' => $warehouses,
            'take_categories' => $take_categories,
            'totalRows' => $totalRows,
            'total_amount' => $total_amount,
        ]);

    }

    //-------------- Store New Take -----------\\

    public function store(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'create', Take::class);

        request()->validate([
            'take.date' => 'required',
            'take.warehouse_id' => 'required',
            'take.take_category_id' => 'required|exists:take_categories,id,deleted_at,NULL',
            'take.details' => 'required',
            'take.amount' => 'required',
        ]);

        Take::create([
            'user_id' => Auth::user()->id,
            'date' => $request['take']['date'],
            'Ref' => $this->getNumberOrder(),
            'warehouse_id' => $request['take']['warehouse_id'],
            'take_category_id' => $request['take']['take_category_id'],
            'details' => $request['take']['details'],
            'amount' => $request['take']['amount'],
        ]);

        return response()->json(['success' => true]);
    }

    //------------ function show -----------\\

    public function show($id)
    {
        //

    }

    //-------------- Update  Take -----------\\

    public function update(Request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'update', Take::class);
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        $take = Take::findOrFail($id);

        // Check If User Has Permission view All Records
        if (!$view_records) {
            // Check If User->id === take->id
            $this->authorizeForUser($request->user('api'), 'check_record', $take);
        }

        request()->validate([
            'take.date' => 'required',
            'take.warehouse_id' => 'required',
            'take.take_category_id' => 'required|exists:take_categories,id,deleted_at,NULL',
            'take.details' => 'required',
            'take.amount' => 'required',
        ]);

        $take->update([
            'date' => $request['take']['date'],
            'warehouse_id' => $request['take']['warehouse_id'],
            'take_category_id' => $request['take']['take_category_id'],
            'details' => $request['take']['details'],
            'amount' => $request['take']['amount'],
        ]);

        return response()->json(['success' => true]);
    }

    //-------------- Delete Take -----------\\

    public function destroy(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'delete', Take::class);
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        $take = Take::findOrFail($id);

        // Check If User Has Permission view All Records
        if (!$view_records) {
            // Check If User->id === take->id
            $this->authorizeForUser($request->user('api'), 'check_record', $take);
        }

        $take->update([
            'deleted_at' => Carbon::now(),
        ]);

        return response()->json(['success' => true]);
    }

    //-------------- Delete by selection  ---------------\\

    public function delete_by_selection(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'delete', Take::class);
        $selectedIds = $request->selectedIds;
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        foreach ($selectedIds as $take_id) {
            $take = Take::findOrFail($take_id);

            // Check If User Has Permission view All Records
            if (!$view_records) {
                // Check If User->id === take->id
                $this->authorizeForUser($request->user('api'), 'check_record', $take);
            }
            $take->update([
                'deleted_at' => Carbon::now(),
            ]);
        }
        return response()->json(['success' => true]);
    }

    //--------------- Reference Number of Take ----------------\\

    public function getNumberOrder()
    {

        $last = DB::table('takes')->latest('id')->first();

        if ($last) {
            $item = $last->Ref;
            $nwMsg = explode("_", $item);
            $inMsg = $nwMsg[1] + 1;
            $code = $nwMsg[0] . '_' . $inMsg;
        } else {
            $code = 'Take_1111';
        }
        return $code;

    }

    //-------------- Export All Takes to EXCEL  ---------------\\

    public function exportExcel(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', Take::class);

        return Excel::download(new TakeExport, 'List_Take.xlsx');
    }

    //---------------- Show Form Create Take ---------------\\

    public function create(Request $request)
    {

        $this->authorizeForUser($request->user('api'), 'create', Take::class);

        $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
        $take_categories = $this->getVisibleTakeCategories();
        $take = [
            'date' => Carbon::now()->format('Y-m-d\TH:i'),
            'warehouse_id' => getDefaultWareHouse(),
            'take_category_id' => "",
            'details' => "",
            'amount' => ""
        ];
        return response()->json([
            'warehouses' => $warehouses,
            'take_categories' => $take_categories,
            'take' => $take,
        ]);
    }

    //------------- Show Form Edit Take -----------\\

    public function edit(Request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'update', Take::class);
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        $Take = Take::where('deleted_at', '=', null)->findOrFail($id);

        // Check If User Has Permission view All Records
        if (!$view_records) {
            // Check If User->id === Take->id
            $this->authorizeForUser($request->user('api'), 'check_record', $Take);
        }

        if ($Take->warehouse_id) {
            if (Warehouse::where('id', $Take->warehouse_id)
                ->where('deleted_at', '=', null)
                ->first()) {
                $data['warehouse_id'] = $Take->warehouse_id;
            } else {
                $data['warehouse_id'] = '';
            }
        } else {
            $data['warehouse_id'] = '';
        }


        $data['date'] = Carbon::createFromDate($Take->date)->format('Y-m-d\TH:i');
        $data['take_category_id'] = $Take->take_category_id ?: '';
        $data['amount'] = $Take->amount;
        $data['details'] = $Take->details;

        $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
        $take_categories = $this->getVisibleTakeCategories();

        return response()->json([
            'take' => $data,
            'warehouses' => $warehouses,
            'take_categories' => $take_categories,
        ]);
    }

    private function getVisibleTakeCategories()
    {
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        return TakeCategory::where('deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name']);
    }

}
