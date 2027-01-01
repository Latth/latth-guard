<?php

namespace App\Rules;

use App\Services\MicrosoftMailService;
use App\Utils\MailServer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Giriş kodu bu adresin posta kutusundan okunabilir mi? */
class ReadableMailbox implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $mailServer = app(MailServer::class);

        if ($mailServer->for($value) !== null) {
            return;
        }

        if (! $mailServer->isMicrosoft($value)) {
            $fail(__('Codes cannot be read from Proton mailboxes, because they do not accept a password. Use another email or choose another login code.'));
        } elseif (! app(MicrosoftMailService::class)->enabled()) {
            $fail(__('Outlook and Hotmail are not turned on for this site. The owner of the site turns them on with GUARD_MICROSOFT_CLIENT_ID.'));
        }
    }

    /** Microsoft dışındaki kutular şifreyle okunur; geçersiz adreste DNS'e sorulmaz. */
    public static function needsPassword(mixed $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && app(MailServer::class)->for($email) !== null;
    }
}
