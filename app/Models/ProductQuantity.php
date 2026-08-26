<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductQuantity extends Model
{
    protected $table = 'product_quantities';

    protected $fillable = [
        'product_id', 'product_variant_id', 'qty',
    ];

    protected $casts = [
        'product_id' => 'integer',
        'product_variant_id' => 'integer',
        'qty' => 'double',
    ];

}
