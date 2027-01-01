<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** Bir anahtara bağlanmış oyun. account_id, hesap silindiyse boştur. */
class KeySlot extends Model
{
    protected $fillable = [
        'license_key_id',
        'account_id',
        'used_game',
        'last_code',
        'last_code_get',
        'rockstar_last_used',
    ];

    protected $casts = [
        'last_code_get' => 'datetime',
        'rockstar_last_used' => 'datetime',
    ];

    public function licenseKey(): BelongsTo
    {
        return $this->belongsTo(LicenseKey::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** Yeni Steam Guard kodu için kalan saniye; 0 ise alınabilir. */
    public function secondsUntilGuardCode(): int
    {
        return $this->secondsUntilRefresh($this->last_code_get);
    }

    /** Yeni 2FA kodu için kalan saniye; 0 ise alınabilir. */
    public function secondsUntilRockstarCode(): int
    {
        return $this->secondsUntilRefresh($this->rockstar_last_used);
    }

    private function secondsUntilRefresh(?Carbon $lastUsed): int
    {
        $hours = (int) $this->licenseKey->refresh_get_time;

        if (! $lastUsed || $hours < 1) {
            return 0;
        }

        return max(0, (int) ceil(now()->diffInSeconds($lastUsed->copy()->addHours($hours))));
    }
}
