<?php

namespace App\Policies;

use App\Models\EmployeePurchaseAccount;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeePurchaseAccountPolicy
{
    use HandlesAuthorization;

    public function view(User $user)
    {
        return $this->has($user, 'employee_purchases_view');
    }

    public function create(User $user)
    {
        return $this->has($user, 'employee_purchases_add');
    }

    public function update(User $user)
    {
        return $this->has($user, 'employee_purchases_edit');
    }

    public function delete(User $user)
    {
        return $this->has($user, 'employee_purchases_delete');
    }

    public function approve(User $user)
    {
        return $this->has($user, 'employee_purchases_approve');
    }

    public function report(User $user)
    {
        return $this->has($user, 'employee_purchases_report');
    }

    private function has(User $user, $permissionName)
    {
        if ($user->hasEmployeePurchaseAccess()) {
            return true;
        }

        $permission = Permission::where('name', $permissionName)->first();
        return $permission ? $user->hasRole($permission->roles) : false;
    }
}
