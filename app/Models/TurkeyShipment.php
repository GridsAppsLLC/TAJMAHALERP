<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TurkeyShipment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'Ref', 'date', 'shipping_worker_name', 'packages', 'exchange_rate', 'bank_fees_usd',
        'local_transport_ils', 'external_transport_ils',
        'previous_shipping_balance_usd', 'remaining_shipping_transfer_usd',
        'notes', 'created_by', 'employee_wage_entry_id',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'packages' => 'integer',
        'exchange_rate' => 'double',
        'bank_fees_usd' => 'double',
        'local_transport_ils' => 'double',
        'external_transport_ils' => 'double',
        'previous_shipping_balance_usd' => 'double',
        'remaining_shipping_transfer_usd' => 'double',
        'created_by' => 'integer',
        'employee_wage_entry_id' => 'integer',
    ];

    public function companies()
    {
        return $this->hasMany(TurkeyShipmentCompany::class, 'turkey_shipment_id');
    }

    public function transfers()
    {
        return $this->hasMany(TurkeyShipmentTransfer::class, 'turkey_shipment_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
