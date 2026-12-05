<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An employee in «مشتريات الموظفات». Each has a single account made of purchase cycles
 * (EmployeePurchaseAccount rows), at most one of them open at a time.
 */
class PurchaseEmployee extends Model
{
    use SoftDeletes;

    protected $table = 'purchase_employees';

    protected $fillable = ['name', 'code', 'phone', 'is_active', 'notes'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function cycles()
    {
        return $this->hasMany(EmployeePurchaseAccount::class, 'employee_id');
    }

    public function openCycle()
    {
        return $this->hasOne(EmployeePurchaseAccount::class, 'employee_id')
            ->where('status', EmployeePurchaseAccount::STATUS_OPEN)
            ->latest('id');
    }
}
