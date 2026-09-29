<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashierDiscrepancyEntry extends Model
{
    const TYPE_OVERAGE = 'overage';
    const TYPE_SHORTAGE = 'shortage';
    const TYPE_REVERSAL = 'reversal';

    protected $dates = ['date'];

    protected $fillable = [
        'Ref', 'cycle_id', 'cashier_id', 'cashier_name', 'date', 'shift',
        'type', 'amount', 'signed_amount', 'balance_after', 'cash_closing_ref',
        'notes', 'created_by', 'reversal_of_id', 'reversal_reason',
    ];

    protected $casts = [
        'cycle_id' => 'integer',
        'cashier_id' => 'integer',
        'amount' => 'double',
        'signed_amount' => 'double',
        'balance_after' => 'double',
        'created_by' => 'integer',
        'reversal_of_id' => 'integer',
    ];

    public function cycle()
    {
        return $this->belongsTo(CashierDiscrepancyCycle::class, 'cycle_id');
    }

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
