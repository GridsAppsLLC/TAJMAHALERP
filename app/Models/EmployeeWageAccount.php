<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeWageAccount extends Model
{
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'Ref', 'employee_id', 'employee_name', 'account_type', 'default_rate',
        'default_wage', 'status', 'notes', 'created_by',
    ];

    protected $casts = [
        'employee_id' => 'integer',
        'default_rate' => 'double',
        'default_wage' => 'double',
        'created_by' => 'integer',
    ];

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cycles()
    {
        return $this->hasMany(EmployeeWageCycle::class, 'employee_wage_account_id');
    }

    public function entries()
    {
        return $this->hasMany(EmployeeWageEntry::class, 'employee_wage_account_id');
    }
}
