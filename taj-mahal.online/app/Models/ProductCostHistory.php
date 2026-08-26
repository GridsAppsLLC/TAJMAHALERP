<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductCostHistory extends Model
{
    protected $table = 'product_cost_histories';

    protected $fillable = [
        'total'
    ];

    protected $casts = [
        'total' => 'double',
    ];

}
