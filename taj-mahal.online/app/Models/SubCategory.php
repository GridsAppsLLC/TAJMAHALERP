<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubCategory extends Model
{
    protected $dates = ['deleted_at'];

    protected $fillable = [
        'code', 'name', 'category_id'
    ];


    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');

    }


}
