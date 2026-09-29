<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TurkeyShipmentCompany extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'turkey_shipment_id', 'name', 'purchases_usd',
        'high_price_pieces', 'low_price_pieces',
    ];

    protected $casts = [
        'turkey_shipment_id' => 'integer',
        'purchases_usd' => 'double',
        'high_price_pieces' => 'integer',
        'low_price_pieces' => 'integer',
    ];

    public function shipment()
    {
        return $this->belongsTo(TurkeyShipment::class, 'turkey_shipment_id');
    }
}
