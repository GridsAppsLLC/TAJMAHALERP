<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeWageCycle extends Model
{
    const STATUS_OPEN = 'open';
    const STATUS_CLOSED = 'closed';

    protected $dates = ['started_at', 'closed_at'];

    protected $fillable = [
        'Ref', 'employee_wage_account_id', 'status', 'started_at', 'closed_at',
        'closed_by', 'total_commissions', 'total_bonuses', 'total_additions',
        'settled_amount', 'net_total', 'currency_totals', 'closing_notes',
    ];

    protected $casts = [
        'employee_wage_account_id' => 'integer',
        'closed_by' => 'integer',
        'total_commissions' => 'double',
        'total_bonuses' => 'double',
        'total_additions' => 'double',
        'settled_amount' => 'double',
        'net_total' => 'double',
        'currency_totals' => 'array',
    ];

    public function account()
    {
        return $this->belongsTo(EmployeeWageAccount::class, 'employee_wage_account_id');
    }

    public function entries()
    {
        return $this->hasMany(EmployeeWageEntry::class, 'employee_wage_cycle_id');
    }

    public function closer()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
