<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorePredefinedEvent extends Model
{
    protected $fillable = ['store_id', 'predefined_event_id', 'enabled'];

    protected $casts = ['enabled' => 'boolean'];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function predefinedEvent(): BelongsTo
    {
        return $this->belongsTo(PredefinedEvent::class);
    }
}
