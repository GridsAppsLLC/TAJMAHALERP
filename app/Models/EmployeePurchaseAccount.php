<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeePurchaseAccount extends Model
{
    use SoftDeletes;

    const STATUS_OPEN = 'open';
    const STATUS_APPROVED = 'approved';

    protected $dates = ['deleted_at', 'month', 'approved_at'];

    protected $fillable = [
        'Ref', 'employee_id', 'employee_name', 'employee_code', 'warehouse_id', 'user_id', 'approved_by',
        'sale_id', 'month', 'status', 'subtotal', 'discount_total', 'GrandTotal',
        'salary_deducted_amount', 'salary_remaining_amount', 'salary_payment_status',
        'approved_at', 'notes',
    ];

    protected $casts = [
        'employee_id' => 'integer',
        'warehouse_id' => 'integer',
        'user_id' => 'integer',
        'approved_by' => 'integer',
        'sale_id' => 'integer',
        'subtotal' => 'double',
        'discount_total' => 'double',
        'GrandTotal' => 'double',
        'salary_deducted_amount' => 'double',
        'salary_remaining_amount' => 'double',
    ];

    public function employee()
    {
        return $this->belongsTo(PurchaseEmployee::class, 'employee_id');
    }

    public function details()
    {
        return $this->hasMany(EmployeePurchaseDetail::class);
    }

    public function activeDetails()
    {
        return $this->hasMany(EmployeePurchaseDetail::class)->where('status', EmployeePurchaseDetail::STATUS_HELD);
    }

    public function audits()
    {
        return $this->hasMany(EmployeePurchaseAudit::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }
}
