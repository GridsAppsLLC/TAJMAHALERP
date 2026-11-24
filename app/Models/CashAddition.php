<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashAddition extends Model
{
    use SoftDeletes;

    const TYPE_ADDITION = 'addition';
    const TYPE_DEDUCTION = 'deduction';
    const STATUS_ACTIVE = 'active';
    const STATUS_CANCELED = 'canceled';

    protected $dates = ['deleted_at', 'date', 'canceled_at'];

    protected $fillable = [
        'Ref', 'date', 'type', 'user_id', 'created_by', 'sale_id', 'sale_ref', 'order_number',
        'delivery_employee', 'amount', 'reason', 'status', 'notes', 'cancel_reason', 'canceled_by', 'canceled_at',
        'reservation_deposit_id',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'created_by' => 'integer',
        'sale_id' => 'integer',
        'amount' => 'double',
        'canceled_by' => 'integer',
    ];

    public function cashier()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }
}
