<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JordanShipmentSupplier extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'jordan_shipment_id', 'name', 'purchases_jod',
        'first_class_pieces', 'second_class_pieces',
    ];

    protected $casts = [
        'jordan_shipment_id' => 'integer',
        'purchases_jod' => 'double',
        'first_class_pieces' => 'integer',
        'second_class_pieces' => 'integer',
    ];

    public function shipment()
    {
        return $this->belongsTo(JordanShipment::class, 'jordan_shipment_id');
    }
}
