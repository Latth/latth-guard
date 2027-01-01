<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Platform extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'icon',
        'description',
        'active',
    ];

    protected $casts = ['active' => 'boolean'];
}
