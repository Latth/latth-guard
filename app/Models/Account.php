<?php

namespace App\Models;

use App\Models\Concerns\SignsIn;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection as BaseCollection;

/** Satılan oyun hesabı ve ana girişi. Şifreli alanlar APP_KEY ile korunur. */
class Account extends Model
{
    use SignsIn;

    protected $fillable = [
        'store_id',
        'steam_app_id',
        'title',
        'username',
        'steam_password',
        'email_code',
        'mailbox_id',
        'totp_code',
        'totp_secret',
        'platform_name',
        'show_for_all',
        'min_tier',
        'notes',
        'editable',
        'custom_cover_url',
    ];

    protected $hidden = [
        'steam_password',
        'totp_secret',
        'mailbox_id',
        'mailbox',
        'linkedLogin',
    ];

    protected $casts = [
        'steam_password' => 'encrypted',
        'totp_secret' => 'encrypted',
        'email_code' => 'boolean',
        'totp_code' => 'boolean',
        'show_for_all' => 'integer',
        'editable' => 'boolean',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** Oyun açılırken istenen ikinci hesap; çoğu oyunda yoktur. */
    public function linkedLogin(): HasOne
    {
        return $this->hasOne(LinkedLogin::class);
    }

    /**
     * Müşterinin sırayla kullandığı girişler: main, sonra varsa linked.
     *
     * @return BaseCollection<string, Account|LinkedLogin>
     */
    public function logins(): BaseCollection
    {
        return collect(['main' => $this, 'linked' => $this->linkedLogin])->filter();
    }

    /** Bu tür kodu veren ilk giriş; giriş seçmeyen eski API çağrıları için. */
    public function loginWithCode(string $type): string
    {
        return $this->logins()->search(fn ($login) => in_array($type, $login->codeTypes(), true)) ?: 'main';
    }

    /** İki giriş de aynı adla okunabilsin diye: LinkedLogin'de sütunun adı password'dür. */
    protected function password(): Attribute
    {
        return Attribute::get(fn () => $this->steam_password);
    }

    /**
     * Oyunun geniş görselleri, en iyisi önde: biri yüklenmezse sıradaki denenir. Temaların arka planlarında kullanılır.
     *
     * @return list<string>
     */
    public function wideCovers(): array
    {
        $steam = $this->steam_app_id ? 'https://cdn.cloudflare.steamstatic.com/steam/apps/'.rawurlencode($this->steam_app_id) : null;

        return array_values(array_filter([
            $steam ? $steam.'/library_hero.jpg' : null,
            $this->hasVideoCover() ? null : $this->custom_cover_url,
            $steam ? $steam.'/header.jpg' : null,
        ]));
    }

    public function hasVideoCover(): bool
    {
        return (bool) preg_match('/\.(webm|mp4|ogg)(\?.*)?$/i', (string) $this->custom_cover_url);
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

    /** Herkese açık hali: hiçbir giriş bilgisi olmadan. */
    public function onlyGameDetails(): static
    {
        $this->username = null;
        $this->steam_password = null;
        $this->totp_secret = null;
        $this->mailbox_id = null;
        $this->setRelation('linkedLogin', null);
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
            'platform_name' => $this->platform_name,
            'notes' => $this->notes,
            ...$this->codeSummary(),
            'logins' => $this->logins()->map(fn ($login, $id) => [
                'id' => $id,
                'platform' => $login->platform_name ?: 'Steam',
                'username' => $login->username,
                'password' => $login->password,
                'codes' => $login->codeTypes(),
            ])->values(),
        ];
    }

    /** API'nin ikinci girişten önceki alanları: hangi kod istenebilir? */
    public function codeSummary(): array
    {
        $types = $this->logins()->flatMap->codeTypes();

        return [
            'otp_type' => $types->contains('email') ? 'email' : ($types->contains('totp') ? 'totp' : 'none'),
            'has_rockstar' => (int) $types->contains('totp'),
        ];
    }
}
