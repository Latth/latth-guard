<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bir anahtardaki oyunun bir girişinden alınan kodlar: sonuncusu, zamanı ve toplam sayısı. */
class LoginCode extends Model
{
    protected $fillable = ['key_slot_id', 'login', 'type', 'code', 'taken_at', 'total'];

    protected $casts = [
        'taken_at' => 'datetime',
        'total' => 'integer',
    ];

    public function slot(): BelongsTo
    {
        return $this->belongsTo(KeySlot::class, 'key_slot_id');
    }
}
