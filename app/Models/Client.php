<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{

    protected $dates = ['deleted_at'];

    protected $fillable = [
        'name', 'code', 'adresse', 'email', 'phone','phone2', 'country', 'city',
        'reward_points', 'reward_points_earned', 'reward_points_redeemed', 'reward_status', 'registered_at',
        'store_password', 'created_by',

    ];

    protected $hidden = [
        'store_password',
    ];

    protected $casts = [
        'code' => 'integer',
        'reward_points' => 'integer',
        'reward_points_earned' => 'integer',
        'reward_points_redeemed' => 'integer',
    ];

    public function rewardTransactions()
    {
        return $this->hasMany(RewardPointTransaction::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }
}
