<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeePurchaseDetail extends Model
{
    use SoftDeletes;

    const STATUS_HELD = 'held';
    const STATUS_RETURNED = 'returned';
    const STATUS_REMOVED = 'removed';

    protected $dates = ['deleted_at', 'date'];

    protected $fillable = [
        'date', 'employee_purchase_account_id', 'product_id', 'product_variant_id',
        'sale_unit_id', 'status', 'price', 'discount', 'quantity', 'total',
        'color', 'size', 'added_by',
    ];

    protected $casts = [
        'employee_purchase_account_id' => 'integer',
        'product_id' => 'integer',
        'product_variant_id' => 'integer',
        'sale_unit_id' => 'integer',
        'price' => 'double',
        'discount' => 'double',
        'quantity' => 'double',
        'total' => 'double',
        'added_by' => 'integer',
    ];

    public function account()
    {
        return $this->belongsTo(EmployeePurchaseAccount::class, 'employee_purchase_account_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function productVariant()
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by');
    }
}
