<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JordanShipmentTransfer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'jordan_shipment_id', 'amount_jod', 'paid_nis',
    ];

    protected $casts = [
        'jordan_shipment_id' => 'integer',
        'amount_jod' => 'double',
        'paid_nis' => 'double',
    ];

    public function shipment()
    {
        return $this->belongsTo(JordanShipment::class, 'jordan_shipment_id');
    }
}
