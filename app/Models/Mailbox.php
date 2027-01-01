<?php

namespace App\Models;

use App\Utils\MailServer;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Giriş kodlarının geldiği posta kutusu. Bir kutuyu birçok hesap kullanabilir. */
class Mailbox extends Model
{
    protected $fillable = ['store_id', 'email', 'password'];

    protected $hidden = ['password', 'token', 'token_at', 'address'];

    protected $casts = [
        'password' => 'encrypted',
        'token' => 'encrypted',
        'token_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Microsoft bağlantısı tek bir kutuya aittir; e-posta değişirse yeniden bağlanmalı
        static::updating(function (Mailbox $mailbox) {
            if ($mailbox->isDirty('email')) {
                $mailbox->forceFill(['token' => null, 'token_at' => null, 'address' => null]);
            }
        });
    }

    /** Aynı kutu iki kez kaydedilmesin diye hep küçük harfle saklanır. */
    protected function email(): Attribute
    {
        return Attribute::set(fn (string $value) => strtolower(trim($value)));
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    public function linkedLogins(): HasMany
    {
        return $this->hasMany(LinkedLogin::class);
    }

    /** accountTotal() için sayılacaklar. İki girişi de bu kutuda olan hesap bir kez sayılır. */
    public static function usage(): array
    {
        return ['accounts', 'linkedLogins' => fn ($query) => $query->whereDoesntHave('account', fn ($query) => $query->whereColumn('accounts.mailbox_id', 'linked_logins.mailbox_id'))];
    }

    public function accountTotal(): int
    {
        return $this->accounts_count + $this->linked_logins_count;
    }

    /** Microsoft kutusu henüz bağlanmamış ya da bağlantısı kopmuş. */
    public function needsMicrosoft(): bool
    {
        return ! $this->token && ($this->address || MailServer::isMicrosoftAddress($this->email));
    }
}
