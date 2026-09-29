<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationDetail extends Model
{
    protected $fillable = [
        'date', 'reservation_id', 'sale_unit_id', 'quantity', 'product_id', 'total',
        'product_variant_id', 'price', 'TaxNet', 'discount', 'discount_method', 'tax_method',
    ];

    protected $casts = [
        'reservation_id' => 'integer',
        'sale_unit_id' => 'integer',
        'quantity' => 'double',
        'product_id' => 'integer',
        'product_variant_id' => 'integer',
        'total' => 'double',
        'price' => 'double',
        'TaxNet' => 'double',
        'discount' => 'double',
    ];

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function productVariant()
    {
        return $this->belongsTo(ProductVariant::class);
    }
}
