<?php

namespace App\Utils;

use App\Models\Store;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

/**
 * Mağaza giriş kodları. Kod yalnızca isteyen oturumda, yalnızca istenen mağaza için
 * ve yalnızca bir kez geçerlidir. Kodun kendisi hiçbir yerde düz metin tutulmaz.
 */
class StoreLoginCode
{
    private const SESSION_KEY = 'store_login_token';

    private const MAX_ATTEMPTS = 5;

    /** Bu oturum için yeni kod üretir. Mağaza yoksa null döner; oturum yine de aynı görünür. */
    public static function issue(?Store $store): ?string
    {
        self::forget();

        $token = Str::random(40);
        Session::put(self::SESSION_KEY, $token);

        if (! $store) {
            return null;
        }

        $code = GeneratorUtils::generateNumericCode(6);

        Cache::put(self::cacheKey($token), [
            'store_id' => $store->id,
            'hash' => self::hash($token, $code),
        ], now()->addMinutes(config('guard.login_code.minutes')));

        return $code;
    }

    /** Kod doğruysa mağazayı döndürür ve kodu geçersiz kılar. */
    public static function redeem(string $code): ?Store
    {
        $token = Session::get(self::SESSION_KEY);

        if (! is_string($token)) {
            return null;
        }

        // Sayaç kontrolden önce artar; eşzamanlı istekler sınırı aşamaz.
        if (RateLimiter::hit('store-login:'.$token, config('guard.login_code.minutes') * 60) > self::MAX_ATTEMPTS) {
            self::forget();

            return null;
        }

        $pending = Cache::get(self::cacheKey($token));

        if (! $pending || ! hash_equals($pending['hash'], self::hash($token, $code))) {
            return null;
        }

        // pull: aynı kodla gelen ikinci istek boş döner.
        if (! Cache::pull(self::cacheKey($token))) {
            return null;
        }

        Session::forget(self::SESSION_KEY);

        return Store::find($pending['store_id']);
    }

    /** Komut satırından tek kullanımlık giriş bağlantısı için belirteç üretir. */
    public static function issueLinkToken(Store $store, int $minutes): string
    {
        $token = Str::random(64);
        Cache::put(self::linkKey($token), $store->id, now()->addMinutes($minutes));

        return $token;
    }

    /** Bağlantı geçerliyse mağazayı döndürür, bağlantıyı harcamaz. */
    public static function findLinkToken(string $token): ?Store
    {
        $storeId = Cache::get(self::linkKey($token));

        return $storeId ? Store::find($storeId) : null;
    }

    /** Bağlantı geçerliyse mağazayı döndürür ve bağlantıyı geçersiz kılar. */
    public static function redeemLinkToken(string $token): ?Store
    {
        $storeId = Cache::pull(self::linkKey($token));

        return $storeId ? Store::find($storeId) : null;
    }

    private static function linkKey(string $token): string
    {
        return 'store-login-link:'.hash('sha256', $token);
    }

    private static function forget(): void
    {
        $token = Session::pull(self::SESSION_KEY);

        if (is_string($token)) {
            Cache::forget(self::cacheKey($token));
        }
    }

    private static function cacheKey(string $token): string
    {
        return 'store-login:'.hash('sha256', $token);
    }

    private static function hash(string $token, string $code): string
    {
        return hash_hmac('sha256', $token.'|'.$code, (string) config('app.key'));
    }
}
