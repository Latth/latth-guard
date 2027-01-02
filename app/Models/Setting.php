<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Panelde değiştirilen site ayarı. Kaydı olmayan ayar varsayılan değerindedir; bkz. ThemeService. */
class Setting extends Model
{
    protected $fillable = [
        'name',
        'value',
    ];

    protected $casts = [
        'value' => 'json',
    ];
}
