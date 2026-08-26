<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OnlineEmployee extends Model
{
    use SoftDeletes;

    protected $dates = ['deleted_at'];

    protected $fillable = ['user_id', 'display_name', 'statut'];

    protected $casts = [
        'user_id' => 'integer',
        'statut' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function defaultNames()
    {
        return [
            'هدى قاسم',
            'بتول ابو سمري',
            'ليان عفانة',
            'مي عربي',
            'ياسمين ورني',
            'سميرة الخطيب',
            'دانا أبو فارة',
        ];
    }

    public static function activeNames()
    {
        $names = self::whereNull('deleted_at')
            ->where('statut', 1)
            ->orderBy('display_name')
            ->pluck('display_name')
            ->filter()
            ->values();

        return $names->isEmpty() ? collect(self::defaultNames()) : $names;
    }

    public static function activeForSelect()
    {
        $employees = self::with('user:id,username,firstname,lastname')
            ->whereNull('deleted_at')
            ->where('statut', 1)
            ->orderBy('display_name')
            ->get();

        if ($employees->isEmpty()) {
            return collect(self::defaultNames())->map(function ($name) {
                return [
                    'id' => $name,
                    'username' => $name,
                    'firstname' => '',
                    'lastname' => '',
                    'display_name' => $name,
                ];
            })->values();
        }

        return $employees->map(function ($employee) {
            return [
                'id' => $employee->user_id ?: $employee->display_name,
                'username' => $employee->user ? $employee->user->username : $employee->display_name,
                'firstname' => $employee->user ? $employee->user->firstname : '',
                'lastname' => $employee->user ? $employee->user->lastname : '',
                'display_name' => $employee->display_name,
            ];
        })->values();
    }
}
