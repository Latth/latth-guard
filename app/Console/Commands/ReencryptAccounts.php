<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * APP_KEY değiştirildikten sonra hesap ve posta şifrelerini yeni anahtarla yeniden şifreler.
 *
 *   1. .env: APP_PREVIOUS_KEYS=<eski anahtar>, APP_KEY=<yeni anahtar>
 *   2. php artisan config:clear && php artisan guard:reencrypt
 *   3. Komut hatasız biterse APP_PREVIOUS_KEYS satırını sil.
 */
class ReencryptAccounts extends Command
{
    protected $signature = 'guard:reencrypt';

    protected $description = 'Re-encrypt account and mailbox passwords with the current APP_KEY';

    /** Tablo => şifreli sütunları */
    private const TABLES = [
        'accounts' => ['steam_password', 'totp_secret'],
        'linked_logins' => ['password', 'totp_secret'],
        'mailboxes' => ['password', 'token'],
    ];

    public function handle(): int
    {
        $updated = 0;
        $failed = [];

        foreach (self::TABLES as $table => $fields) {
            DB::table($table)->orderBy('id')->select(['id', ...$fields])
                ->chunkById(200, function ($rows) use ($table, $fields, &$updated, &$failed) {
                    foreach ($rows as $row) {
                        try {
                            $values = [];
                            foreach ($fields as $field) {
                                if ($row->$field !== null && $row->$field !== '') {
                                    // Crypt, geçerli anahtar tutmazsa APP_PREVIOUS_KEYS'i dener
                                    $values[$field] = Crypt::encryptString(Crypt::decryptString($row->$field));
                                }
                            }
                        } catch (DecryptException) {
                            $failed[] = "{$table} {$row->id}";

                            continue;
                        }

                        if ($values) {
                            DB::table($table)->where('id', $row->id)->update($values);
                            $updated++;
                        }
                    }
                });
        }

        $this->info("{$updated} accounts and mailboxes were re-encrypted.");

        if ($failed) {
            $this->error('Could not decrypt these records (left unchanged): '.implode(', ', $failed));
            $this->error('Do NOT remove APP_PREVIOUS_KEYS from .env.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
