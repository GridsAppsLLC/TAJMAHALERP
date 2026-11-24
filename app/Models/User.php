<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;
    protected $dates = ['deleted_at'];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'firstname', 'lastname', 'username', 'email', 'password', 'phone', 'statut', 'avatar', 'role_id',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'role_id' => 'integer',
        'statut' => 'integer',
    ];

    public function oauthAccessToken()
    {
        return $this->hasMany('\App\Models\OauthAccessToken');
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class);
    }

    public function assignRole(Role $role)
    {
        return $this->roles()->save($role);
    }

    public function hasRole($role)
    {
        if (is_string($role)) {
            return $this->roles->contains('name', $role);
        }
        return !!$role->intersect($this->roles)->count();
    }

    public function hasAdminFeatureAccess()
    {
        $usernames = ['support', 'admin', 'superadmin', 'super_admin'];
        if (in_array(strtolower((string) $this->username), $usernames)) {
            return true;
        }

        $roles = ['Owner', 'Admin', 'Super Admin', 'SuperAdmin', 'administrator'];
        return $this->roles->contains(function ($role) use ($roles) {
            return in_array($role->name, $roles) || in_array($role->label, $roles);
        });
    }

    public function hasFeaturePermission($permission)
    {
        if ($this->hasAdminFeatureAccess()) {
            return true;
        }

        return $this->roles->contains(function ($role) use ($permission) {
            return $role->inRole($permission);
        });
    }

    public function hasEmployeePurchaseAccess()
    {
        return $this->hasAdminFeatureAccess();
    }

}
