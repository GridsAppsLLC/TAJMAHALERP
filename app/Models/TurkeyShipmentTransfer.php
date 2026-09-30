<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TurkeyShipmentTransfer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'turkey_shipment_id', 'date', 'amount_usd', 'exchange_rate', 'notes',
    ];

    protected $casts = [
        'turkey_shipment_id' => 'integer',
        'date' => 'date:Y-m-d',
        'amount_usd' => 'double',
        'exchange_rate' => 'double',
    ];

    public function shipment()
    {
        return $this->belongsTo(TurkeyShipment::class, 'turkey_shipment_id');
    }
}
