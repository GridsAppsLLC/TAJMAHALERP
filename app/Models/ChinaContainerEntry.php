<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChinaContainerEntry extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'china_container_id', 'category', 'quantity', 'unit_price_rmb', 'notes',
    ];

    protected $casts = [
        'china_container_id' => 'integer',
        'quantity' => 'integer',
        'unit_price_rmb' => 'double',
    ];

    public function container()
    {
        return $this->belongsTo(ChinaContainer::class, 'china_container_id');
    }
}
