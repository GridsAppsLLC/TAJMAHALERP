<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashMovementReason extends Model
{
    use SoftDeletes;

    const TYPE_ADDITION = 'addition';
    const TYPE_DEDUCTION = 'deduction';

    protected $fillable = [
        'name', 'type', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
