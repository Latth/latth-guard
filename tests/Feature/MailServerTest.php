<?php

use App\Exceptions\KeyException;
use App\Services\SteamGuardService;
use App\Utils\MailServer;

/** DNS'e sormadan, alan adının MX kaydı buymuş gibi davranır. */
function mailServer(string ...$records): MailServer
{
    return new class($records) extends MailServer
    {
        public function __construct(private array $records) {}

        protected function mxRecords(string $domain): array
        {
            return $this->records;
        }
    };
}

test('the mail server is found from the address', function (string $email, ?string $host) {
    expect(mailServer()->for($email))->toBe($host);
})->with([
    ['a@gmail.com', 'imap.gmail.com'],
    ['a@YANDEX.com.tr', 'imap.yandex.com'],
    ['a@icloud.com', 'imap.mail.me.com'],
    ['a@gmx.de', 'imap.gmx.net'],
    ['a@hotmail.com', null],
    ['a@proton.me', null],
    ['a@shop.test', 'mail.shop.test'],
]);

test('the provider of an own domain is found from its mx record', function (string $record, ?string $host) {
    expect(mailServer($record)->for('a@shop.test'))->toBe($host);
})->with([
    ['ALT1.ASPMX.L.GOOGLE.COM', 'imap.gmail.com'],
    ['mx.yandex.net', 'imap.yandex.com'],
    ['mx.zoho.com', 'imappro.zoho.com'],
    ['shop-test.mail.protection.outlook.com', null],
    ['mx.notgoogle.com', 'mail.shop.test'],
    ['google.com.evil.test', 'mail.shop.test'],
]);

test('microsoft mailboxes are told apart', function (string $email, string $record, bool $microsoft) {
    expect(mailServer($record)->isMicrosoft($email))->toBe($microsoft);
})->with([
    ['a@hotmail.com', '', true],
    ['a@shop.test', 'shop-test.mail.protection.outlook.com', true],
    ['a@proton.me', '', false],
    ['a@gmail.com', '', false],
]);

test('servers in the settings come first', function () {
    config(['guard.mailbox.hosts' => ['hotmail.com' => 'bridge.test']]);

    expect(mailServer()->for('a@hotmail.com'))->toBe('bridge.test');
});

test('a mailbox that cannot be read is refused in the form and for the customer', function () {
    $store = makeStore();
    $form = ['title' => 'Game', 'username' => 'u', 'mailbox_id' => 'new', 'email' => 'a@hotmail.com', 'password' => 'p'];

    $this->actingAs($store)->post('/store/accounts/store-account', [...$form, 'otp_type' => 'email'])->assertSessionHasErrors('email');
    expect($store->accounts()->count())->toBe(0);

    $this->post('/store/accounts/store-account', [...$form, 'otp_type' => 'none'])->assertSessionHasNoErrors();
    $this->post('/store/accounts/store-account', [...$form, 'mailbox_id' => $store->mailboxes()->sole()->id, 'otp_type' => 'email'])->assertSessionHasErrors('mailbox_id');
    $this->post('/store/mailboxes', ['email' => 'a@proton.me', 'password' => 'p'])->assertSessionHasErrors('email');

    expect(fn () => app(SteamGuardService::class)->latestCode($store->accounts()->sole()))->toThrow(KeyException::class, 'cannot be read');
});
