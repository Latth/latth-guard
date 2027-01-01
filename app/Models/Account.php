<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satılan oyun hesabı. Şifreli alanlar APP_KEY ile korunur. */
class Account extends Model
{
    protected $fillable = [
        'store_id',
        'steam_app_id',
        'title',
        'username',
        'steam_password',
        'otp_type',
        'mailbox_id',
        'has_rockstar',
        'rockstar_secret',
        'platform_name',
        'show_for_all',
        'min_tier',
        'notes',
        'editable',
        'custom_cover_url',
    ];

    protected $hidden = [
        'steam_password',
        'rockstar_secret',
        'mailbox_id',
        'mailbox',
    ];

    protected $casts = [
        'steam_password' => 'encrypted',
        'rockstar_secret' => 'encrypted',
        'has_rockstar' => 'integer', // API 0/1 döner
        'show_for_all' => 'integer',
        'editable' => 'boolean',
    ];

    /** Giriş kodunun geldiği posta kutusu. */
    public function mailbox(): BelongsTo
    {
        return $this->belongsTo(Mailbox::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** Ana sayfa ve giriş sayfalarında görünen kapaklar: en son eklenen, kapağı olan herkese açık oyunlar. */
    public static function showcase(int $count): Collection
    {
        return static::query()
            ->where('show_for_all', 1)
            ->where(fn ($query) => $query->where('steam_app_id', '!=', '')->orWhere('custom_cover_url', '!=', ''))
            ->whereRelation('store', 'global_access', true)
            ->latest('id')
            ->limit(50)
            ->get(['id', 'title', 'steam_app_id', 'custom_cover_url'])
            ->unique('title')
            ->take($count)
            ->values();
    }

    /** Anahtar sahibine gösterilecek hali: posta kutusu olmadan. */
    public function sensitiveHiddenAccount(): static
    {
        $this->mailbox_id = null;
        $this->created_at = null;
        $this->updated_at = null;

        return $this;
    }

    /** Herkese açık hali: hiçbir giriş bilgisi olmadan. */
    public function onlyGameDetails(): static
    {
        $this->username = null;
        $this->steam_password = null;
        $this->rockstar_secret = null;
        $this->mailbox_id = null;
        $this->created_at = null;
        $this->updated_at = null;
        $this->notes = null;
        $this->editable = null;

        return $this;
    }

    public function toApiResponse(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'username' => $this->username,
            'steam_password' => $this->steam_password,
            'steam_app_id' => $this->steam_app_id,
            'otp_type' => $this->otp_type,
            'platform_name' => $this->platform_name,
            'has_rockstar' => $this->has_rockstar,
            'notes' => $this->notes,
        ];
    }
}
