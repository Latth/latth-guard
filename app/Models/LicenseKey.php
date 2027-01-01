<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** Müşteriye verilen lisans anahtarı. Bağlı oyunlar slots'tadır; boş slotun oyununu müşteri seçer. */
class LicenseKey extends Model
{
    protected $fillable = [
        'store_id',
        'customer_id',
        'use_key',
        'is_reward',
        'status',
        'max_accounts',
        'end_date',
        'refresh_get_time',
        'first_use',
        'last_ip',
    ];

    protected $attributes = [
        'status' => 1,
        'max_accounts' => 1,
        'is_reward' => false,
    ];

    protected $casts = [
        'is_reward' => 'boolean',
        'status' => 'integer',
        'max_accounts' => 'integer',
        'end_date' => 'integer',
        'refresh_get_time' => 'integer',
        'first_use' => 'datetime',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(KeySlot::class);
    }

    // Panelden kapatılmış mı?
    public function isDisabled(): bool
    {
        return $this->status === 0;
    }

    /** Bitiş anı; süresiz veya hiç kullanılmamış anahtarda null. */
    public function expiresAt(): ?Carbon
    {
        return $this->end_date !== null && $this->first_use !== null
            ? $this->first_use->copy()->addDays($this->end_date)
            : null;
    }

    public function isOutdated(): bool
    {
        return (bool) $this->expiresAt()?->isPast();
    }

    // Anahtarla hesap bilgisi veya kod alınabilir mi?
    public function isUsable(): bool
    {
        return ! $this->isDisabled() && ! $this->isOutdated();
    }

    /** Panel süzgeci: active, unused, expired veya disabled. */
    public function scopeWithState(Builder $query, string $state): void
    {
        match ($state) {
            'disabled' => $query->where('status', 0),
            'unused' => $query->where('status', '!=', 0)->whereNull('first_use'),
            'expired' => $query->where('status', '!=', 0)->where(fn ($query) => $this->whereExpired($query)),
            'active' => $query->where('status', '!=', 0)->whereNotNull('first_use')
                ->where(fn ($query) => $query->whereNull('end_date')->orWhereNot(fn ($query) => $this->whereExpired($query))),
            default => null,
        };
    }

    // Gün eklemenin SQL'i her veritabanında farklı; bunun yerine kullanılan her süre için ayrı koşul yazılır
    private function whereExpired(Builder $query): void
    {
        $query->whereRaw('1 = 0');

        foreach (self::whereNotNull('end_date')->distinct()->pluck('end_date') as $days) {
            $query->orWhere(fn ($query) => $query->where('end_date', $days)->whereNotNull('first_use')->where('first_use', '<', now()->subDays($days)));
        }
    }

    public function freeSlots(): int
    {
        return max(0, $this->max_accounts - $this->slots()->count());
    }

    /** Bağlı oyunların adları; panel listeleri için. */
    public function gameTitles(): string
    {
        return $this->slots->pluck('used_game')->filter()->join(', ');
    }

    public function lastUsedAt(): ?Carbon
    {
        return $this->slots->flatMap(fn (KeySlot $slot) => [$slot->last_code_get, $slot->rockstar_last_used])->filter()->max();
    }
}
