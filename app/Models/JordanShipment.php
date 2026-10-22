<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JordanShipment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'Ref', 'date', 'shipping_worker_name', 'status', 'exchange_rate', 'first_class_shipping_rate',
        'second_class_shipping_rate', 'transfer_fees_jod', 'shopper_rate',
        'notes', 'created_by', 'employee_wage_entry_id',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'exchange_rate' => 'double',
        'first_class_shipping_rate' => 'double',
        'second_class_shipping_rate' => 'double',
        'transfer_fees_jod' => 'double',
        'shopper_rate' => 'double',
        'created_by' => 'integer',
        'employee_wage_entry_id' => 'integer',
    ];

    public function suppliers()
    {
        return $this->hasMany(JordanShipmentSupplier::class, 'jordan_shipment_id');
    }

    public function transfers()
    {
        return $this->hasMany(JordanShipmentTransfer::class, 'jordan_shipment_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
