<?php

namespace App\Utils;

use PragmaRX\Google2FA\Google2FA;
use Throwable;

/** Saklanan gizli anahtardan 2FA kodu üretir. */
class TotpService
{
    /** Gizli anahtar geçersizse null döner. Girdi otpauth:// adresi de olabilir. */
    public function currentCode(?string $secret): ?string
    {
        $secret = $this->extractSecret((string) $secret);

        if ($secret === '') {
            return null;
        }

        try {
            return (new Google2FA)->setEnforceGoogleAuthenticatorCompatibility(false)->getCurrentOtp($secret);
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    private function extractSecret(string $input): string
    {
        if (str_starts_with($input, 'otpauth://')) {
            parse_str((string) parse_url($input, PHP_URL_QUERY), $query);
            $input = (string) ($query['secret'] ?? '');
        }

        // Uygulamalar anahtarı dörderli gruplar halinde gösterir
        return strtoupper(preg_replace('/[\s-]+/', '', $input));
    }
}
