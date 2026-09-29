<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TakeCategory extends Model
{
    protected $fillable = [
        'user_id', 'name', 'description', 'created_at', 'updated_at', 'deleted_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo('App\Models\User');
    }

    public function takes()
    {
        return $this->hasMany('App\Models\Take');
    }
}
