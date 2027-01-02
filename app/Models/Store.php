<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Storage;

/** Satıcı mağaza. Panele giriş yapan kullanıcı da budur. */
class Store extends Authenticatable
{
    /** Yüklenen logoların local diskteki klasörü */
    public const LOGO_FOLDER = 'logos';

    protected $fillable = [
        'parent_store_id',
        'store_name',
        'slug',
        'custom_domain',
        'logo',
        'contact_email',
        'contact_whatsapp',
        'contact_discord',
        'contact_website',
        'admin_email',
        'superadmin',
        'global_access',
        'max_generate',
        'generated_count',
        'ref_code',
        'tier',
        'theme',
    ];

    protected $attributes = [
        'superadmin' => false,
        'global_access' => true,
        'generated_count' => 0,
    ];

    protected $casts = [
        'superadmin' => 'boolean',
        'global_access' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::deleted(fn (self $store) => $store->logo && Storage::disk('local')->delete($store->logo));
    }

    public function logoUrl(): ?string
    {
        return $this->logo ? route('store.logo', ['store' => $this->id, 'v' => substr(md5($this->logo), 0, 8)]) : null;
    }

    /**
     * Müşterilere gösterilen iletişim bağlantıları.
     *
     * @return list<array{0: string, 1: string, 2: string}> ikon, metin, adres
     */
    public function contactLinks(): array
    {
        return array_values(array_filter([
            $this->contact_whatsapp ? ['chat', 'WhatsApp', 'https://wa.me/'.$this->contact_whatsapp] : null,
            $this->contact_discord ? ['users', 'Discord', $this->contact_discord] : null,
            $this->contact_email ? ['mail', $this->contact_email, 'mailto:'.$this->contact_email] : null,
            $this->contact_website ? ['globe', parse_url($this->contact_website, PHP_URL_HOST) ?: $this->contact_website, $this->contact_website] : null,
        ]));
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    public function mailboxes(): HasMany
    {
        return $this->hasMany(Mailbox::class);
    }

    public function licenseKeys(): HasMany
    {
        return $this->hasMany(LicenseKey::class);
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(AccountReport::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(StoreEvent::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(StoreReview::class);
    }

    // Mağazanın açık tuttuğu hazır kampanyalar
    public function activePredefinedEvents(): BelongsToMany
    {
        return $this->belongsToMany(PredefinedEvent::class, 'store_predefined_events')
            ->wherePivot('enabled', true);
    }

    public function isDealer(): bool
    {
        return $this->parent_store_id !== null;
    }

    public function parentStore(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_store_id');
    }

    public function dealers(): HasMany
    {
        return $this->hasMany(self::class, 'parent_store_id');
    }

    // Bayinin satmasına izin verilen üst mağaza hesapları
    public function accountAccess(): HasMany
    {
        return $this->hasMany(StoreAccountAccess::class);
    }

    /** Mağazanın müşterilerine verebileceği hesaplar. */
    public function sellableAccounts(): Collection
    {
        if (! $this->isDealer()) {
            return $this->accounts()->orderBy('title')->get();
        }

        // Bayi: yalnızca üst mağazanın açtığı ve satış limiti dolmamış hesaplar
        $accountIds = $this->accountAccess()
            ->where('enabled', true)
            ->get()
            ->filter(fn (StoreAccountAccess $access) => $access->hasRoomFor(1))
            ->pluck('account_id');

        return Account::whereIn('id', $accountIds)
            ->where('store_id', $this->parent_store_id)
            ->orderBy('title')
            ->get();
    }

    // Süper yönetici kendini dışarıda bırakamasın diye kapatılamaz
    public function canUsePanel(): bool
    {
        return $this->superadmin || $this->global_access;
    }

    // Mağaza girişinde "beni hatırla" yok
    public function getRememberTokenName()
    {
        return null;
    }

    public function setRememberToken($value): void
    {
        //
    }
}
