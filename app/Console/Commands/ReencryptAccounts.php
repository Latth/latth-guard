<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * APP_KEY değiştirildikten sonra hesap şifrelerini yeni anahtarla yeniden şifreler.
 *
 *   1. .env: APP_PREVIOUS_KEYS=<eski anahtar>, APP_KEY=<yeni anahtar>
 *   2. php artisan config:clear && php artisan guard:reencrypt
 *   3. Komut hatasız biterse APP_PREVIOUS_KEYS satırını sil.
 */
class ReencryptAccounts extends Command
{
    protected $signature = 'guard:reencrypt';

    protected $description = 'Re-encrypt account passwords with the current APP_KEY';

    private const FIELDS = ['steam_password', 'password', 'rockstar_secret', 'mailbox_token'];

    public function handle(): int
    {
        $updated = 0;
        $failed = [];

        DB::table('accounts')->orderBy('id')->select(['id', ...self::FIELDS])
            ->chunkById(200, function ($accounts) use (&$updated, &$failed) {
                foreach ($accounts as $account) {
                    try {
                        $values = [];
                        foreach (self::FIELDS as $field) {
                            if ($account->$field !== null && $account->$field !== '') {
                                // Crypt, geçerli anahtar tutmazsa APP_PREVIOUS_KEYS'i dener
                                $values[$field] = Crypt::encryptString(Crypt::decryptString($account->$field));
                            }
                        }
                    } catch (DecryptException) {
                        $failed[] = $account->id;

                        continue;
                    }

                    if ($values) {
                        DB::table('accounts')->where('id', $account->id)->update($values);
                        $updated++;
                    }
                }
            });

        $this->info("{$updated} accounts were re-encrypted.");

        if ($failed) {
            $this->error('Could not decrypt these accounts (left unchanged): '.implode(', ', $failed));
            $this->error('Do NOT remove APP_PREVIOUS_KEYS from .env.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
