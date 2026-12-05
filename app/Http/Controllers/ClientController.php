<?php

namespace App\Http\Controllers;

use App\Exports\ClientsExport;
use App\Models\Client;
use App\Models\PurchaseEmployee;
use Illuminate\Validation\ValidationException;
use App\Models\Role;
use App\Models\User;
use App\Models\RewardPointTransaction;
use App\Models\RewardSetting;
use App\Models\Sale;
use App\Services\RewardsService;
use App\utils\helpers;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use DB;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ClientController extends BaseController
{

    //------------- Get ALL Customers -------------\\

    public function index(request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', Client::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType=="none"?'desc':$request->SortType;

        $helpers = new helpers();
        // Filter fields With Params to retrieve
        $columns = array(0 => 'name', 1 => 'code', 2 => 'phone', 3 => 'email');
        $param = array(0 => 'like', 1 => 'like', 2 => 'like', 3 => 'like');
        $data = array();

        $clients = Client::where('deleted_at', '=', null);

        //Multiple Filter
        $Filtred = $helpers->filter($clients, $columns, $param, $request)
        // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('name', 'LIKE', "%{$request->search}%")
                        ->orWhere('code', 'LIKE', "%{$request->search}%")
                        ->orWhere('phone', 'LIKE', "%{$request->search}%")
                        ->orWhere('email', 'LIKE', "%{$request->search}%");
                });
            });
        $totalRows = $Filtred->count();
        $clients = $Filtred->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        // Who added each customer is only shown to users who can see everyone's records
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        $creators = $view_records
            ? User::whereIn('id', $clients->pluck('created_by')->filter())->pluck('username', 'id')
            : collect();
        $clients->each(function ($client) use ($creators) {
            $client->created_by_name = $creators->get($client->created_by);
        });

        return response()->json([
            'clients' => $clients,
            'totalRows' => $totalRows,
        ]);
    }

    //------------- Store new Customer -------------\\

    public function store(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'create', Client::class);

        $this->validate($request, [
            'name' => 'required',
            'adresse' => 'nullable',
            'phone' => 'required',
            'phone2' => 'nullable',
            'reward_status' => 'nullable|in:active,blocked',
            'email' => 'nullable|unique:clients',
            'email' => ['nullable',Rule::unique('clients')->where(function ($query) {
                return $query->where('deleted_at', '=', null);
            })],
            'country' => 'nullable',
            'city' => 'nullable',
        ], [
            'email.unique' => 'This Email already taken.',
        ]);

        $duplicatePhone = $this->duplicatePhoneResponse($request);
        if ($duplicatePhone) {
            return $duplicatePhone;
        }

        Client::create([
            'name' => $request['name'],
            'code' => $this->getNumberOrder(),
            'adresse' => $request['adresse'],
            'phone' => $request['phone'],
            'phone2' => $request['phone2'],
            'email' => $request['email'],
            'country' => $request['country'],
            'city' => $request['city'],
            'registered_at' => Carbon::now(),
            'reward_status' => $request->input('reward_status', 'active'),
            'created_by' => Auth::id(),
        ]);
        return response()->json(['success' => true]);
    }

    //------------ function show -----------\\

    public function show($id){
        //

    }

    //------------- Update Customer -------------\\

    private function assertNotEmployeeClient($ids): void
    {
        if (PurchaseEmployee::withTrashed()->whereIn('client_id', (array) $ids)->exists()) {
            throw ValidationException::withMessages([
                'client' => 'هذا الحساب مرتبط بمشتريات الموظفين. يرجى إدارة بياناته من قائمة الموظفين.',
            ]);
        }
    }

    public function update(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'update', Client::class);
        $this->assertNotEmployeeClient($id);
        $this->validate($request, [
            'email' => 'nullable|unique:clients',
            'email' => ['nullable',Rule::unique('clients')->ignore($id)->where(function ($query) {
                return $query->where('deleted_at', '=', null);
            })],
            'name' => 'required',
            'adresse' => 'nullable',
            'phone' => 'required',
            'phone2' => 'nullable',
            'reward_status' => 'nullable|in:active,blocked',
            'country' => 'nullable',
            'city' => 'nullable',
        ], [
            'email.unique' => 'This Email already taken.',
        ]);

        $duplicatePhone = $this->duplicatePhoneResponse($request, $id);
        if ($duplicatePhone) {
            return $duplicatePhone;
        }

        Client::whereId($id)->update([
            'name' => $request['name'],
            'adresse' => $request['adresse'],
            'phone' => $request['phone'],
            'phone2' => $request['phone2'],
            'email' => $request['email'],
            'country' => $request['country'],
            'city' => $request['city'],
            'reward_status' => $request->input('reward_status', 'active'),
        ]);
        return response()->json(['success' => true]);

    }

    private function duplicatePhoneResponse(Request $request, $ignoreId = null)
    {
        foreach (['phone', 'phone2'] as $field) {
            $owner = $this->findPhoneOwner($request[$field], $ignoreId);
            if ($owner) {
                return response()->json([
                    'errors' => [
                        $field => ['رقم الهاتف مكرر، مسجل للزبون: ' . $owner->name],
                    ],
                ], 422);
            }
        }

        return null;
    }

    private function findPhoneOwner($phone, $ignoreId = null)
    {
        $normalized = preg_replace('/\D+/', '', (string) $phone);
        if ($normalized === '') {
            return null;
        }

        $query = Client::where('deleted_at', '=', null)
            ->where(function ($query) use ($normalized) {
                $query->whereRaw($this->normalizedPhoneSql('phone') . ' = ?', [$normalized])
                    ->orWhereRaw($this->normalizedPhoneSql('phone2') . ' = ?', [$normalized]);
            });

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->first();
    }

    private function normalizedPhoneSql($column)
    {
        return "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE({$column}, ''), ' ', ''), '-', ''), '/', ''), '+', ''), '(', ''), ')', '')";
    }

    //------------- delete client -------------\\

    public function destroy(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'delete', Client::class);
        $this->assertNotEmployeeClient($id);

        Client::whereId($id)->update([
            'deleted_at' => Carbon::now(),
        ]);
        return response()->json(['success' => true]);
    }

    //-------------- Delete by selection  ---------------\\

    public function delete_by_selection(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'delete', Client::class);
        $selectedIds = $request->selectedIds;
        $this->assertNotEmployeeClient($selectedIds);

        foreach ($selectedIds as $Client_id) {
            Client::whereId($Client_id)->update([
                'deleted_at' => Carbon::now(),
            ]);
        }
        return response()->json(['success' => true]);
    }

    //------------- Export  ALL Customers in EXCEL -------------\\

    public function exportExcel(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', Client::class);

        return Excel::download(new ClientsExport, 'Clients.xlsx');
    }

    //------------- get Number Order Customer -------------\\

    public function getNumberOrder()
    {
        $last = DB::table('clients')->latest('id')->first();

        if ($last) {
            $code = $last->code + 1;
        } else {
            $code = 1;
        }
        return $code;
    }

    //------------- Get Clients Without Paginate -------------\\

    public function Get_Clients_Without_Paginate()
    {
        $clients = Client::where('deleted_at', '=', null)->get(['id', 'name', 'code', 'phone', 'reward_points']);
        return response()->json($clients);
    }

    public function rewardsProfile(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'view', Client::class);

        $client = Client::where('deleted_at', '=', null)->findOrFail($id);
        $rewards = app(RewardsService::class);
        $transactions = RewardPointTransaction::with('sale:id,Ref,date,GrandTotal', 'saleReturn:id,Ref,date,GrandTotal')
            ->where('client_id', $client->id)
            ->latest()
            ->limit(100)
            ->get();
        $lastSales = Sale::where('client_id', $client->id)
            ->where('deleted_at', '=', null)
            ->latest('date')
            ->limit(10)
            ->get(['id', 'date', 'Ref', 'GrandTotal', 'paid_amount', 'payment_statut']);

        return response()->json([
            'client' => $client,
            'points_value' => $rewards->currencyValue($client->reward_points),
            'last_sales' => $lastSales,
            'transactions' => $transactions,
        ]);
    }

    public function rewardsSearch(Request $request)
    {
        // POS uses this for customer lookup and points, so POS access is enough.
        $user = $request->user('api');
        if (!$user->can('view', Client::class)) {
            $this->authorizeForUser($user, 'Sales_pos', Sale::class);
        }

        $search = trim((string) $request->get('search', ''));
        $normalizedSearch = preg_replace('/\D+/', '', $search);

        $clients = Client::where('deleted_at', '=', null);

        if ($search !== '') {
            $like = "%{$search}%";
            $startsWith = "{$search}%";
            $normalizedLike = "%{$normalizedSearch}%";
            $normalizedStartsWith = "{$normalizedSearch}%";
            $phoneExpr = "REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(phone, ''), ' ', ''), '-', ''), '/', ''), '+', '')";
            $phone2Expr = "REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(phone2, ''), ' ', ''), '-', ''), '/', ''), '+', '')";
            $codeExpr = "CAST(COALESCE(code, '') AS CHAR)";

            $clients->where(function ($query) use ($like, $normalizedLike, $normalizedSearch, $phoneExpr, $phone2Expr, $codeExpr) {
                $query->where('name', 'LIKE', $like)
                    ->orWhere('phone', 'LIKE', $like)
                    ->orWhere('phone2', 'LIKE', $like)
                    ->orWhere('code', 'LIKE', $like);

                if ($normalizedSearch !== '') {
                    $query->orWhereRaw("{$phoneExpr} LIKE ?", [$normalizedLike])
                        ->orWhereRaw("{$phone2Expr} LIKE ?", [$normalizedLike])
                        ->orWhereRaw("{$codeExpr} LIKE ?", [$normalizedLike]);
                }
            });

            $clients->orderByRaw(
                "CASE
                    WHEN {$phoneExpr} = ? OR {$phone2Expr} = ? OR {$codeExpr} = ? OR name = ? THEN 0
                    WHEN {$phoneExpr} LIKE ? OR {$phone2Expr} LIKE ? OR {$codeExpr} LIKE ? THEN 1
                    WHEN name LIKE ? THEN 2
                    WHEN {$phoneExpr} LIKE ? OR {$phone2Expr} LIKE ? OR {$codeExpr} LIKE ? THEN 3
                    WHEN name LIKE ? THEN 4
                    ELSE 5
                END",
                [
                    $normalizedSearch,
                    $normalizedSearch,
                    $normalizedSearch,
                    $search,
                    $normalizedStartsWith,
                    $normalizedStartsWith,
                    $normalizedStartsWith,
                    $startsWith,
                    $normalizedLike,
                    $normalizedLike,
                    $normalizedLike,
                    $like,
                ]
            );
        }

        $clients = $clients
            ->orderBy('reward_points', 'desc')
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'code', 'phone', 'phone2', 'reward_points', 'reward_status']);

        return response()->json($clients);
    }

    public function rewardsManualAdjust(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'update', Client::class);

        $this->validate($request, [
            'points' => 'required|integer|min:1',
            'type' => 'required|in:manual_add,manual_deduct',
            'description' => 'nullable|string',
        ]);

        $client = Client::where('deleted_at', '=', null)->findOrFail($id);
        $transaction = app(RewardsService::class)->manualAdjust(
            $client,
            $request->points,
            $request->type,
            $request->description,
            $request->user('api')->id
        );

        return response()->json(['success' => true, 'transaction' => $transaction]);
    }

    public function rewardsSettings(Request $request)
    {
        // POS uses this for customer lookup and points, so POS access is enough.
        $user = $request->user('api');
        if (!$user->can('view', Client::class)) {
            $this->authorizeForUser($user, 'Sales_pos', Sale::class);
        }

        return response()->json(app(RewardsService::class)->settings());
    }

    public function updateRewardsSettings(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'update', Client::class);

        $this->validate($request, [
            'is_enabled' => 'required|boolean',
            'points_per_currency' => 'required|numeric|min:0',
            'points_per_discount_currency' => 'required|integer|min:1',
            'minimum_redeem_points' => 'required|integer|min:1',
            'earn_after_discount' => 'required|boolean',
            'include_shipping' => 'required|boolean',
            'points_expiry_days' => 'nullable|integer|min:1',
            'allow_redeem_during_promotions' => 'required|boolean',
        ]);

        $settings = RewardSetting::firstOrCreate([]);
        $settings->update($request->only([
            'is_enabled',
            'points_per_currency',
            'points_per_discount_currency',
            'minimum_redeem_points',
            'earn_after_discount',
            'include_shipping',
            'points_expiry_days',
            'allow_redeem_during_promotions',
        ]));

        return response()->json(['success' => true, 'settings' => $settings]);
    }

    public function rewardsReport(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', Client::class);

        $query = RewardPointTransaction::query();
        if ($request->date_from && $request->date_to) {
            $query->whereBetween('created_at', [$request->date_from, $request->date_to]);
        }

        $used = abs((clone $query)->where('type', RewardPointTransaction::TYPE_REDEEM)->sum('points'));
        // Net of restores (a return edited or deleted gives points back as positive rows).
        $returnDeducted = abs((clone $query)->where('type', RewardPointTransaction::TYPE_RETURN_DEDUCT)->sum('points'));
        // Points given out, minus what returns took back — returned purchases don't count as issued.
        $issued = (clone $query)->where('points', '>', 0)
            ->where('type', '!=', RewardPointTransaction::TYPE_RETURN_DEDUCT)
            ->sum('points') - $returnDeducted;
        $settings = app(RewardsService::class)->settings();
        $outstandingPoints = Client::where('deleted_at', '=', null)->sum('reward_points');
        $liabilityValue = $settings->points_per_discount_currency
            ? round($outstandingPoints / $settings->points_per_discount_currency, 2)
            : 0;
        $topClients = Client::where('deleted_at', '=', null)
            ->orderBy('reward_points', 'desc')
            ->limit(10)
            ->get(['id', 'name', 'phone', 'code', 'reward_points']);

        return response()->json([
            'issued_points' => $issued,
            'redeemed_points' => $used,
            'return_deducted_points' => $returnDeducted,
            'outstanding_points' => $outstandingPoints,
            'liability_value' => $liabilityValue,
            'top_clients' => $topClients,
        ]);
    }

    // import clients
    public function import_clients(Request $request)
    {
        $file_upload = $request->file('clients');
        $ext = pathinfo($file_upload->getClientOriginalName(), PATHINFO_EXTENSION);
        if ($ext != 'csv') {
            return response()->json([
                'msg' => 'must be in csv format',
                'status' => false,
            ]);
        } else {
            $data = array();
            $rowcount = 0;
            if (($handle = fopen($file_upload, "r")) !== false) {
                $max_line_length = defined('MAX_LINE_LENGTH') ? MAX_LINE_LENGTH : 10000;
                $header = fgetcsv($handle, $max_line_length);
                $header_colcount = count($header);
                while (($row = fgetcsv($handle, $max_line_length)) !== false) {
                    $row_colcount = count($row);
                    if ($row_colcount == $header_colcount) {
                        $entry = array_combine($header, $row);
                        $data[] = $entry;
                    } else {
                        return null;
                    }
                    $rowcount++;
                }
                fclose($handle);
            } else {
                return null;
            }

            $rules = array('email' => 'required|email|unique:clients');
            //-- Create New Client
            foreach ($data as $key => $value) {
                $input['email'] = $value['email'];

                $validator = Validator::make($input, $rules);
                if (!$validator->fails()) {

                    Client::create([
                        'name' => $value['name'] == '' ? null : $value['name'],
                        'code' => $this->getNumberOrder(),
                        'adresse' => $value['adresse'] == '' ? null : $value['adresse'],
                        'phone' => $value['phone'] == '' ? null : $value['phone'],
                        'email' => $value['email'] == '' ? null : $value['email'],
                        'country' => $value['country'] == '' ? null : $value['country'],
                        'city' => $value['city'] == '' ? null : $value['city'],
                        'created_by' => Auth::id(),
                    ]);
                }

            }

            return response()->json([
                'status' => true,
            ], 200);
        }

    }

}
