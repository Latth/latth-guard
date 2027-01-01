<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreEvent extends Model
{
    protected $fillable = ['store_id', 'title', 'content', 'status'];

    protected $casts = ['status' => 'boolean'];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
