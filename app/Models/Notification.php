<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Sistem geneli duyuru. public açıksa müşteriler de görür. */
class Notification extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'content',
        'public',
        'status',
    ];

    protected $casts = [
        'public' => 'boolean',
        'status' => 'boolean',
    ];
}
