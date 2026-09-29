<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChinaContainer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'Ref', 'number', 'name', 'date', 'shipping_worker_name', 'barcode', 'rmb_rate',
        'expense_factor', 'approved', 'notes', 'created_by',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'rmb_rate' => 'double',
        'expense_factor' => 'double',
        'approved' => 'boolean',
        'created_by' => 'integer',
    ];

    public function entries()
    {
        return $this->hasMany(ChinaContainerEntry::class, 'china_container_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
