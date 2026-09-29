<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationDepositLog extends Model
{
    protected $fillable = ['reservation_deposit_id', 'user_id', 'action', 'notes'];

    protected $casts = [
        'reservation_deposit_id' => 'integer',
        'user_id' => 'integer',
    ];

    public function deposit()
    {
        return $this->belongsTo(ReservationDeposit::class, 'reservation_deposit_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
