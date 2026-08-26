<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubSubCategory extends Model
{
    protected $dates = ['deleted_at'];

    protected $fillable = [
        'code', 'name', 'sub_category_id'
    ];


    public function sub_category()
    {
        return $this->belongsTo(SubCategory::class, 'sub_category_id');

    }


}
