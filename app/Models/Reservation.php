<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reservation extends Model
{
    use SoftDeletes;

    const STATUS_ACTIVE = 'active';
    const STATUS_DELIVERED = 'delivered';
    const STATUS_CANCELED = 'canceled';
    const STATUS_EXPIRED = 'expired';

    protected $dates = ['deleted_at', 'date', 'expires_at', 'delivered_at'];

    protected $fillable = [
        'Ref', 'client_id', 'warehouse_id', 'user_id', 'delivered_by', 'date', 'expires_at',
        'delivered_at', 'status', 'tax_rate', 'TaxNet', 'discount', 'shipping', 'GrandTotal',
        'deposit_amount', 'deposit_reglement', 'remaining_amount', 'sale_id', 'notes',
    ];

    protected $casts = [
        'client_id' => 'integer',
        'warehouse_id' => 'integer',
        'user_id' => 'integer',
        'delivered_by' => 'integer',
        'sale_id' => 'integer',
        'tax_rate' => 'double',
        'TaxNet' => 'double',
        'discount' => 'double',
        'shipping' => 'double',
        'GrandTotal' => 'double',
        'deposit_amount' => 'double',
        'remaining_amount' => 'double',
    ];

    public function details()
    {
        return $this->hasMany(ReservationDetail::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function deposit()
    {
        return $this->hasOne(ReservationDeposit::class)->latest('id');
    }
}
