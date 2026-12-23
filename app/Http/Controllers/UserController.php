<?php

namespace App\Http\Controllers;

use App\Exports\UsersExport;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\OnlineEmployee;
use App\Models\role_user;
use App\Models\product_warehouse;
use App\utils\helpers;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Intervention\Image\ImageManagerStatic as Image;
use Maatwebsite\Excel\Facades\Excel;

class UserController extends BaseController
{

    //------------- GET ALL USERS---------\\

    public function index(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'view', User::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType=="none"?'desc':$request->SortType;

        $helpers = new helpers();
        // Filter fields With Params to retrieve
        $columns = array(0 => 'username', 1 => 'statut', 2 => 'phone', 3 => 'email');
        $param = array(0 => 'like', 1 => '=', 2 => 'like', 3 => 'like');
        $data = array();

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $users = User::where(function ($query) use ($ShowRecord) {
            if (!$ShowRecord) {
                return $query->where('id', '=', Auth::user()->id);
            }
        });

        //Multiple Filter
        $Filtred = $helpers->filter($users, $columns, $param, $request)
        // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('username', 'LIKE', "%{$request->search}%")
                        ->orWhere('firstname', 'LIKE', "%{$request->search}%")
                        ->orWhere('lastname', 'LIKE', "%{$request->search}%")
                        ->orWhere('email', 'LIKE', "%{$request->search}%")
                        ->orWhere('phone', 'LIKE', "%{$request->search}%");
                });
            });
        $totalRows = $Filtred->count();
        $users = $Filtred->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        $roles = Role::where('deleted_at', null)->get(['id', 'name']);

        return response()->json([
            'users' => $users,
            'roles' => $roles,
            'totalRows' => $totalRows,
        ]);
    }

    //------------- GET USER Auth ---------\\

    public function GetUserAuth(Request $request)
    {
        $helpers = new helpers();
        $user['avatar'] = Auth::user()->avatar;
        $user['username'] = Auth::user()->username;
        $user['currency'] = $helpers->Get_Currency();
        $user['logo'] = Setting::first()->logo;
        $user['footer'] = Setting::first()->footer;
        $user['developed_by'] = Setting::first()->developed_by;
        // This is a derived capability, not a configurable cashier permission.
        $permissions = Auth::user()->roles()->first()->permissions->pluck('name')
            ->reject(function ($permission) { return in_array($permission, ['financial_categories_admin', 'taj_catalog_manage'], true); })
            ->values();
        if (Auth::user()->hasAdminFeatureAccess()) {
            $permissions->push('financial_categories_admin');
            if (Auth::user()->statut && \App\Services\TajCatalog::manageable()) {
                $permissions->push('taj_catalog_manage');
            }
        }
        if (Auth::user()->hasEmployeePurchaseAccess()) {
            $permissions = $permissions->merge([
                'employee_purchases_view',
                'employee_purchases_add',
                'employee_purchases_edit',
                'employee_purchases_delete',
                'employee_purchases_approve',
                'employee_purchases_report',
                'cashier_discrepancies_admin',
                'cash_additions_admin',
                'home_card_cash_additions',
                'home_card_sales',
                'home_card_return_sales',
                'home_card_return_purchases',
                'home_card_revenue',
                'home_card_purchases',
                'home_card_end_capital',
                'home_card_expenses',
                'home_card_takes',
                'home_card_profit',
                'reservation_deposits_admin',
                'employee_wages_admin',
                'turkey_shipments_admin',
                'china_containers_admin',
                'jordan_shipments_admin',
                'mobile_control_admin',
            ])->unique()->values();
        }
        $products_alerts = product_warehouse::join('products', 'product_warehouse.product_id', '=', 'products.id')
            ->whereRaw('qte <= stock_alert')
            ->where('product_warehouse.deleted_at', null)
            ->count();

        return response()->json([
            'success' => true,
            'user' => $user,
            'notifs' => $products_alerts,
            'permissions' => $permissions,
        ]);
    }

    //------------- GET USER ROLES ---------\\

    public function GetUserRole(Request $request)
    {

        $roles = Auth::user()->roles()->with('permissions')->first();

        $data = [];
        if ($roles) {
            foreach ($roles->permissions as $permission) {
                $data[] = $permission->name;

            }
            return response()->json(['success' => true, 'data' => $data]);
        }

    }

    //------------- STORE NEW USER ---------\\

    public function store(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'create', User::class);
        $this->validate($request, [
            'email' => 'required|unique:users',
        ], [
            'email.unique' => 'This Email already taken.',
        ]);
        \DB::transaction(function () use ($request) {
            if ($request->hasFile('avatar')) {

                $image = $request->file('avatar');
                $filename = rand(11111111, 99999999) . $image->getClientOriginalName();

                $image_resize = Image::make($image->getRealPath());
                $image_resize->resize(128, 128);
                $image_resize->save(public_path('/images/avatar/' . $filename));

            } else {
                $filename = 'no_avatar.png';
            }

            $User = new User;
            $User->firstname = $request['firstname'];
            $User->lastname  = $request['lastname'];
            $User->username  = $request['username'];
            $User->email     = $request['email'];
            $User->phone     = $request['phone'];
            $User->password  = Hash::make($request['password']);
            $User->avatar    = $filename;
            $User->role_id   = $request['role'];
            $User->save();

            $role_user = new role_user;
            $role_user->user_id = $User->id;
            $role_user->role_id = $request['role'];
            $role_user->save();

        }, 10);

        return response()->json(['success' => true]);
    }

    //------------ function show -----------\\

    public function show($id){
        //

        }

    //------------- UPDATE  USER ---------\\

    public function update(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'update', User::class);

        $this->validate($request, [
            'email' => 'required|email|unique:users',
            'email' => Rule::unique('users')->ignore($id),
        ], [
            'email.unique' => 'This Email already taken.',
        ]);

        \DB::transaction(function () use ($id ,$request) {
            $user = User::findOrFail($id);
            $current = $user->password;

            if ($request->NewPassword != 'null') {
                if ($request->NewPassword != $current) {
                    $pass = Hash::make($request->NewPassword);
                } else {
                    $pass = $user->password;
                }

            } else {
                $pass = $user->password;
            }

            $currentAvatar = $user->avatar;
            if ($request->avatar != $currentAvatar) {

                $image = $request->file('avatar');
                $path = public_path() . '/images/avatar';
                $filename = rand(11111111, 99999999) . $image->getClientOriginalName();

                $image_resize = Image::make($image->getRealPath());
                $image_resize->resize(128, 128);
                $image_resize->save(public_path('/images/avatar/' . $filename));

                $userPhoto = $path . '/' . $currentAvatar;
                if (file_exists($userPhoto)) {
                    if ($user->avatar != 'no_avatar.png') {
                        @unlink($userPhoto);
                    }
                }
            } else {
                $filename = $currentAvatar;
            }

            User::whereId($id)->update([
                'firstname' => $request['firstname'],
                'lastname' => $request['lastname'],
                'username' => $request['username'],
                'email' => $request['email'],
                'phone' => $request['phone'],
                'password' => $pass,
                'avatar' => $filename,
                'statut' => $request['statut'],
                'role_id' => $request['role'],
            ]);

            role_user::where('user_id' , $id)->update([
                'user_id' => $id,
                'role_id' => $request['role'],
            ]);

        }, 10);

        return response()->json(['success' => true]);

    }

    //------------- Export USERS to EXCEL ---------\\

    public function exportExcel(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', User::class);

        return Excel::download(new UsersExport, 'Users.xlsx');
    }

    //------------- DELETE USER ---------\\

    public function destroy(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'delete', User::class);
        $currentUserId = $request->user('api')->id;

        if ((int) $id === (int) $currentUserId) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete the current user.',
            ], 422);
        }

        try {
            DB::transaction(function () use ($id, $currentUserId) {
                $user = User::find($id);

                if (!$user) {
                    return;
                }

                $userReferences = DB::select("
                    select table_name as table_name_value,
                           column_name as column_name_value
                    from information_schema.key_column_usage
                    where referenced_table_schema = database()
                      and referenced_table_name = 'users'
                ");

                foreach ($userReferences as $reference) {
                    $table = $reference->table_name_value;
                    $column = $reference->column_name_value;

                    if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
                        continue;
                    }

                    if ($table === 'role_user') {
                        DB::table($table)->where($column, $user->id)->delete();
                    } else {
                        DB::table($table)
                            ->where($column, $user->id)
                            ->update([$column => $currentUserId]);
                    }
                }

                $user->delete();
            }, 10);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json(['success' => true]);
    }

    //------------- UPDATE PROFILE ---------\\

    public function updateProfile(Request $request)
    {
        $id = Auth::user()->id;
        $user = User::findOrFail($id);
        $current = $user->password;

        if ($request->NewPassword != 'undefined') {
            if ($request->NewPassword != $current) {
                $pass = Hash::make($request->NewPassword);
            } else {
                $pass = $user->password;
            }

        } else {
            $pass = $user->password;
        }

        $currentAvatar = $user->avatar;
        if ($request->avatar != $currentAvatar) {

            $image = $request->file('avatar');
            $path = public_path() . '/images/avatar';
            $filename = rand(11111111, 99999999) . $image->getClientOriginalName();

            $image_resize = Image::make($image->getRealPath());
            $image_resize->resize(128, 128);
            $image_resize->save(public_path('/images/avatar/' . $filename));

            $userPhoto = $path . '/' . $currentAvatar;

            if (file_exists($userPhoto)) {
                if ($user->avatar != 'no_avatar.png') {
                    @unlink($userPhoto);
                }
            }
        } else {
            $filename = $currentAvatar;
        }

        User::whereId($id)->update([
            'firstname' => $request['firstname'],
            'lastname' => $request['lastname'],
            'username' => $request['username'],
            'email' => $request['email'],
            'phone' => $request['phone'],
            'password' => $pass,
            'avatar' => $filename,

        ]);

        return response()->json(['avatar' => $filename, 'user' => $request['username']]);

    }

    //----------- IsActivated (Update Statut User) -------\\

    public function IsActivated(request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'update', User::class);

        $user = Auth::user();
        if ($request['id'] !== $user->id) {
            User::whereId($id)->update([
                'statut' => $request['statut'],
            ]);
            return response()->json([
                'success' => true,
            ]);
        } else {
            return response()->json([
                'success' => false,
            ]);
        }
    }

    public function GetPermissions()
    {
        $roles = Auth::user()->roles()->with('permissions')->first();
        $data = [];
        if ($roles) {
            foreach ($roles->permissions as $permission) {
                $item[$permission->name]['slug'] = $permission->name;
                $item[$permission->name]['id'] = $permission->id;

            }
            if (Auth::user()->hasEmployeePurchaseAccess()) {
                foreach ([
                    'employee_purchases_view',
                    'employee_purchases_add',
                    'employee_purchases_edit',
                    'employee_purchases_delete',
                    'employee_purchases_approve',
                    'employee_purchases_report',
                    'cashier_discrepancies_admin',
                    'cash_additions_admin',
                    'home_card_cash_additions',
                    'home_card_sales',
                    'home_card_return_sales',
                    'home_card_return_purchases',
                    'home_card_revenue',
                    'home_card_purchases',
                    'home_card_end_capital',
                    'home_card_expenses',
                    'home_card_takes',
                    'home_card_profit',
                    'reservation_deposits_admin',
                    'employee_wages_admin',
                    'turkey_shipments_admin',
                    'china_containers_admin',
                    'jordan_shipments_admin',
                    'mobile_control_admin',
                ] as $permissionName) {
                    $item[$permissionName]['slug'] = $permissionName;
                    $item[$permissionName]['id'] = 0;
                }
            }
            $data[] = $item;
        }
        return $data[0];

    }

    //------------- GET USER Auth ---------\\

    public function GetInfoProfile(Request $request)
    {
        $data = Auth::user();
        return response()->json(['success' => true, 'user' => $data]);
    }

    public function onlineEmployees(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', User::class);

        $employees = OnlineEmployee::with('user:id,username,firstname,lastname')
            ->whereNull('deleted_at')
            ->orderBy('display_name')
            ->get();

        $users = User::where('deleted_at', '=', null)
            ->where('statut', 1)
            ->orderBy('username')
            ->get(['id', 'username', 'firstname', 'lastname'])
            ->map(function ($user) {
                $fullName = trim($user->firstname . ' ' . $user->lastname);
                return [
                    'id' => $user->id,
                    'display_name' => $fullName ?: $user->username,
                ];
            });

        return response()->json([
            'online_employees' => $employees,
            'users' => $users,
        ]);
    }

    public function storeOnlineEmployee(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'create', User::class);

        $this->validate($request, [
            'display_name' => 'required_without:user_id|max:192',
            'user_id' => 'nullable|exists:users,id',
        ]);

        $employee = DB::transaction(function () use ($request) {
            $user = $request->filled('user_id')
                ? User::where('deleted_at', '=', null)->findOrFail($request->user_id)
                : null;

            $displayName = trim($request->display_name ?: '');
            if ($displayName === '' && $user) {
                $displayName = trim($user->firstname . ' ' . $user->lastname) ?: $user->username;
            }

            $employee = OnlineEmployee::withTrashed()->firstOrNew(['display_name' => $displayName]);
            $employee->user_id = $user ? $user->id : null;
            $employee->statut = 1;
            $employee->deleted_at = null;
            $employee->save();

            return $employee;
        });

        return response()->json(['success' => true, 'online_employee' => $employee]);
    }

    public function destroyOnlineEmployee(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'delete', User::class);

        OnlineEmployee::whereNull('deleted_at')->findOrFail($id)->delete();

        return response()->json(['success' => true]);
    }

}
