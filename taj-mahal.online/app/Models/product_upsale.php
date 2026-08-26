<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class product_upsale extends Model
{
    protected $table = 'product_upsale';

    protected $fillable = [
        'product_id', 'discount_type', 'discount', 'qty',
    ];

    protected $casts = [
        'product_id' => 'integer',
        'discount_type' => 'string',
        'discount' => 'double',
        'qty' => 'double',
    ];


}
