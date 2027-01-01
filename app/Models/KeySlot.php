<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Bir anahtara bağlanmış oyun. account_id, hesap silindiyse boştur. */
class KeySlot extends Model
{
    protected $fillable = [
        'license_key_id',
        'account_id',
        'used_game',
    ];

    public function licenseKey(): BelongsTo
    {
        return $this->belongsTo(LicenseKey::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** Bu oyundan alınan kodlar; her giriş ve kod türü için bir kayıt. */
    public function codes(): HasMany
    {
        return $this->hasMany(LoginCode::class);
    }

    public function codeOf(string $login, string $type): ?LoginCode
    {
        return $this->codes->where('login', $login)->firstWhere('type', $type);
    }

    /** Yeni kod için kalan saniye; 0 ise alınabilir. */
    public function secondsUntilCode(string $login, string $type): int
    {
        $last = $this->codeOf($login, $type)?->taken_at;
        $hours = (int) $this->licenseKey->refresh_get_time;

        if (! $last || $hours < 1) {
            return 0;
        }

        return max(0, (int) ceil(now()->diffInSeconds($last->copy()->addHours($hours))));
    }

    /** Oyundaki tüm kodlar için en uzun bekleme. */
    public function longestWait(): int
    {
        return (int) $this->codes->max(fn (LoginCode $code) => $this->secondsUntilCode($code->login, $code->type));
    }

    /** Girişten şimdiye kadar alınan kod sayısı; iki tür birlikte sayılır. */
    public function codesTaken(string $login): int
    {
        return (int) $this->codes->where('login', $login)->sum('total');
    }

    /** Girişten alınabilecek kod sayısı; anahtarda sınır yoksa null. */
    public function codesLeft(string $login): ?int
    {
        $max = $this->licenseKey->max_codes;

        return $max === null ? null : max(0, $max - $this->codesTaken($login));
    }
}
