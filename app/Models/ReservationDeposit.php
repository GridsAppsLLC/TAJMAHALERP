<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReservationDeposit extends Model
{
    use SoftDeletes;

    const STATUS_ACTIVE = 'active';
    const STATUS_USED = 'used';
    const STATUS_REFUNDED = 'refunded';
    const STATUS_CANCELED = 'canceled';

    protected $dates = ['paid_at', 'used_at', 'refunded_at', 'deleted_at'];

    protected $fillable = [
        'Ref', 'reservation_id', 'client_id', 'received_by', 'amount',
        'reservation_total', 'remaining_amount', 'Reglement', 'status',
        'paid_at', 'used_at', 'used_by', 'refunded_at', 'refunded_by',
        'approved_by', 'refund_reason', 'notes',
    ];

    protected $casts = [
        'reservation_id' => 'integer',
        'client_id' => 'integer',
        'received_by' => 'integer',
        'used_by' => 'integer',
        'refunded_by' => 'integer',
        'approved_by' => 'integer',
        'amount' => 'double',
        'reservation_total' => 'double',
        'remaining_amount' => 'double',
    ];

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function refunder()
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function logs()
    {
        return $this->hasMany(ReservationDepositLog::class);
    }
}
