<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RewardPointTransaction extends Model
{
    const TYPE_EARN = 'earn';
    const TYPE_REDEEM = 'redeem';
    const TYPE_RETURN_DEDUCT = 'return_deduct';
    const TYPE_MANUAL_ADD = 'manual_add';
    const TYPE_MANUAL_DEDUCT = 'manual_deduct';
    const TYPE_EXPIRE = 'expire';

    protected $fillable = [
        'client_id',
        'sale_id',
        'sale_return_id',
        'user_id',
        'type',
        'points',
        'balance_after',
        'currency_value',
        'description',
        'expires_at',
    ];

    protected $casts = [
        'client_id' => 'integer',
        'sale_id' => 'integer',
        'sale_return_id' => 'integer',
        'user_id' => 'integer',
        'points' => 'integer',
        'balance_after' => 'integer',
        'currency_value' => 'double',
        'expires_at' => 'datetime',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function saleReturn()
    {
        return $this->belongsTo(SaleReturn::class);
    }
}
