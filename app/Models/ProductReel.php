<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A Bunny Stream video shown in the mobile app's reels, always tied to a POS product —
 * price, stock and sizes come from the product, never from the reel.
 */
class ProductReel extends Model
{
    use SoftDeletes;

    protected $table = 'product_reels';

    protected $fillable = [
        'product_id', 'bunny_video_id', 'title', 'is_active', 'sort_order', 'created_by',
    ];

    protected $casts = [
        'product_id' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'created_by' => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderByDesc('id');
    }
}
