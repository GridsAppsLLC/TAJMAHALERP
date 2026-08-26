<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $dates = ['deleted_at'];

    protected $fillable = [
        'code', 'name', 'parent_id'
    ];

    public function products()
    {
        return $this->hasMany(Product::class, 'category_id');
    }

    public function scopeParentCategory($q)
    {
        return $q->where('parent_id', 0);
    }

    public function scopeSubCategory($q)
    {
        return $q->where('parent_id', '!=', 0);
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');

    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id', 'id');
    }

}
