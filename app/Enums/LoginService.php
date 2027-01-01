<?php

namespace App\Enums;

use Illuminate\Support\Str;

/**
 * Giriş kodunu e-postayla gönderen servisler. Yeni bir servis eklemek için buradaki eşleşmelere birer satır yazılır;
 * kodu kendi satırında duran 6 haneli sayı değilse LoginMailService'e de bir kural gerekir.
 */
enum LoginService: string
{
    case Steam = 'steam';
    case Rockstar = 'rockstar';
    case EA = 'ea';
    case Ubisoft = 'ubisoft';
    case Epic = 'epic';

    /** "EA App" => EA. Platform yazılmamışsa Steam'dir; kodu e-postadan okunamayan platformlarda null. */
    public static function forPlatform(?string $name): ?self
    {
        return blank($name) ? self::Steam : match (Str::before(Str::slug($name), '-')) {
            'steam' => self::Steam,
            'rockstar' => self::Rockstar,
            'ea', 'origin', 'electronic' => self::EA,
            'ubisoft', 'uplay' => self::Ubisoft,
            'epic' => self::Epic,
            default => null,
        };
    }

    /** Steam'in oyun sayfasında yazdığı "üçüncü taraf hesap gerekir" notundaki servis. */
    public static function fromSteamNotice(string $notice): ?self
    {
        return match (true) {
            preg_match('/rockstar/i', $notice) === 1 => self::Rockstar,
            preg_match('/ubisoft|uplay/i', $notice) === 1 => self::Ubisoft,
            preg_match('/\bEA\b|\bOrigin\b|Electronic Arts/', $notice) === 1 => self::EA,
            preg_match('/\bEpic\b/', $notice) === 1 => self::Epic,
            default => null,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Steam => 'Steam',
            self::Rockstar => 'Rockstar',
            self::EA => 'EA',
            self::Ubisoft => 'Ubisoft',
            self::Epic => 'Epic Games',
        };
    }

    /** Kod postalarının geldiği adres */
    public function sender(): string
    {
        return match ($this) {
            self::Steam => 'noreply@steampowered.com',
            self::Rockstar => 'noreply@rockstargames.com',
            self::EA => 'EA@e.ea.com',
            self::Ubisoft => 'updates@account.ubisoft.com',
            self::Epic => 'noreply@acct-auth.epicgames.com',
        };
    }

    /** Servis kodun daha kısa süre geçerli olduğunu söylüyorsa dakikası */
    public function validMinutes(): ?int
    {
        return $this === self::Ubisoft ? 4 : null;
    }

    /** Giriş kodu postasının HTML'inde bulunması gereken iz; konu ve metin hesabın diline göre değişir. */
    public function marker(): ?string
    {
        // Şablonun adı ya da iki aşamalı giriş yardım sayfası (a3218)
        return $this === self::Epic ? '/twofactor|-a3218\b/i' : null;
    }

    /** Aynı posta şifre veya e-posta değiştirirken de gelebiliyor mu? Mağaza formda uyarılır. */
    public function isAmbiguous(): bool
    {
        return in_array($this, [self::Rockstar, self::EA, self::Ubisoft], true);
    }
}
