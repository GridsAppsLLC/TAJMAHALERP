<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RewardSetting extends Model
{
    protected $fillable = [
        'is_enabled',
        'points_per_currency',
        'points_per_discount_currency',
        'minimum_redeem_points',
        'earn_after_discount',
        'include_shipping',
        'points_expiry_days',
        'allow_redeem_during_promotions',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'points_per_currency' => 'double',
        'points_per_discount_currency' => 'integer',
        'minimum_redeem_points' => 'integer',
        'earn_after_discount' => 'boolean',
        'include_shipping' => 'boolean',
        'points_expiry_days' => 'integer',
        'allow_redeem_during_promotions' => 'boolean',
    ];
}
