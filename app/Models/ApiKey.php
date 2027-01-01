<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Mağazanın dış erişim anahtarı. Yalnızca hash'i saklanır, kendisi bir kez gösterilir. */
class ApiKey extends Model
{
    public const PREFIX = 'lg_live_';

    protected $fillable = [
        'store_id',
        'name',
        'key_hash',
        'last_four',
        'allowed_domain',
        'status',
        'last_used_at',
    ];

    protected $hidden = ['key_hash'];

    protected $attributes = ['status' => true];

    protected $casts = [
        'status' => 'boolean',
        'last_used_at' => 'datetime',
    ];

    /**
     * Yeni anahtar üretir. Düz metin yalnızca burada döner.
     *
     * @return array{0: self, 1: string}
     */
    public static function issue(Store $store, string $name, ?string $allowedDomain = null): array
    {
        $plain = self::PREFIX.Str::random(40);

        return [$store->apiKeys()->create([
            'name' => $name,
            'key_hash' => self::hash($plain),
            'last_four' => substr($plain, -4),
            'allowed_domain' => $allowedDomain,
        ]), $plain];
    }

    public static function findByPlainKey(string $plain): ?self
    {
        return self::where('key_hash', self::hash($plain))->first();
    }

    // Anahtar 40 rastgele karakter; tahmin edilemediği için yavaş hash gerekmez
    private static function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** İzinli alan adı boşsa her yerden, doluysa yalnızca o siteden (alt alan adları dahil) kullanılabilir. */
    public function allowsOrigin(?string $origin): bool
    {
        if (! $this->allowed_domain) {
            return true;
        }

        $host = strtolower((string) parse_url((string) $origin, PHP_URL_HOST));
        $allowed = strtolower($this->allowed_domain);

        return $host === $allowed || str_ends_with($host, '.'.$allowed);
    }
}
