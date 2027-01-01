<?php

use App\Models\Account;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

function useKeys(string $current, array $previous = []): void
{
    $encrypter = (new Encrypter($current, 'AES-256-CBC'))->previousKeys($previous);
    app()->instance('encrypter', $encrypter);
    Crypt::clearResolvedInstances();
    Account::encryptUsing($encrypter);
}

afterEach(fn () => Account::encryptUsing(null));

test('accounts stay readable with only the new key after re-encryption', function () {
    [$old, $new] = [random_bytes(32), random_bytes(32)];
    useKeys($old);
    $account = makeAccount(makeStore(), ['steam_password' => 'p@ss', 'password' => 'mail-p@ss']);
    makeLinkedLogin($account, ['password' => 'second-p@ss']);

    useKeys($new, [$old]);
    $this->artisan('guard:reencrypt')->assertSuccessful();

    useKeys($new);
    expect(Account::find($account->id)->steam_password)->toBe('p@ss')
        ->and(Account::find($account->id)->totp_secret)->toBe('JBSWY3DPEHPK3PXP')
        ->and(Account::find($account->id)->mailbox->password)->toBe('mail-p@ss')
        ->and(Account::find($account->id)->linkedLogin)->password->toBe('second-p@ss')->totp_secret->toBe('KRSXG5CTMVRXEZLU');
});

test('unreadable accounts are reported and left untouched', function () {
    useKeys(random_bytes(32));
    $account = makeAccount(makeStore());
    $before = DB::table('accounts')->find($account->id)->steam_password;

    useKeys(random_bytes(32));
    $this->artisan('guard:reencrypt')->assertFailed();

    expect(DB::table('accounts')->find($account->id)->steam_password)->toBe($before);
});
