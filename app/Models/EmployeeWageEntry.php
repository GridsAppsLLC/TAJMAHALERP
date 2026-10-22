<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeWageEntry extends Model
{
    const TYPE_COMMISSION = 'commission';
    const TYPE_BONUS = 'bonus';
    const TYPE_MONTHLY_EXTRA = 'monthly_extra';
    const TYPE_EXTRA_PROFIT = 'extra_profit';
    const TYPE_OVERTIME = 'overtime';
    const TYPE_INCENTIVE = 'incentive';
    const TYPE_OTHER = 'other';
    const TYPE_REVERSAL = 'reversal';

    const CURRENCY_ILS = 'ILS';
    const CURRENCY_USD = 'USD';
    const CURRENCY_JOD = 'JOD';
    const CURRENCIES = [self::CURRENCY_ILS, self::CURRENCY_USD, self::CURRENCY_JOD];

    const METHOD_FIXED = 'fixed';
    const METHOD_PERCENTAGE = 'percentage';

    protected $dates = ['date'];

    protected $fillable = [
        'Ref', 'employee_wage_account_id', 'employee_wage_cycle_id', 'date',
        'type', 'calculation_method', 'base_amount', 'rate', 'amount',
        'signed_amount', 'currency', 'balance_after', 'notes', 'created_by',
        'reversal_of_id', 'reversal_reason',
    ];

    protected $casts = [
        'employee_wage_account_id' => 'integer',
        'employee_wage_cycle_id' => 'integer',
        'base_amount' => 'double',
        'rate' => 'double',
        'amount' => 'double',
        'signed_amount' => 'double',
        'balance_after' => 'double',
        'created_by' => 'integer',
        'reversal_of_id' => 'integer',
    ];

    public function account()
    {
        return $this->belongsTo(EmployeeWageAccount::class, 'employee_wage_account_id');
    }

    public function cycle()
    {
        return $this->belongsTo(EmployeeWageCycle::class, 'employee_wage_cycle_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
