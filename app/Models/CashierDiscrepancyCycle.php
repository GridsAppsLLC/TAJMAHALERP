<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashierDiscrepancyCycle extends Model
{
    const STATUS_OPEN = 'open';
    const STATUS_CLOSED = 'closed';

    protected $dates = ['started_at', 'closed_at'];

    protected $fillable = [
        'Ref', 'status', 'started_at', 'closed_at', 'closed_by',
        'total_overage', 'total_shortage', 'net_total', 'closing_notes',
    ];

    protected $casts = [
        'closed_by' => 'integer',
        'total_overage' => 'double',
        'total_shortage' => 'double',
        'net_total' => 'double',
    ];

    public function entries()
    {
        return $this->hasMany(CashierDiscrepancyEntry::class, 'cycle_id');
    }

    public function closer()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
