<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeePurchaseAudit extends Model
{
    protected $fillable = [
        'employee_purchase_account_id', 'employee_purchase_detail_id', 'user_id',
        'action', 'old_value', 'new_value',
    ];

    protected $casts = [
        'employee_purchase_account_id' => 'integer',
        'employee_purchase_detail_id' => 'integer',
        'user_id' => 'integer',
    ];

    public function account()
    {
        return $this->belongsTo(EmployeePurchaseAccount::class, 'employee_purchase_account_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
