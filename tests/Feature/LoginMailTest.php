<?php

use App\Enums\LoginService;
use App\Exceptions\KeyException;
use App\Models\Account;
use App\Services\LoginMailService;
use App\Services\MicrosoftMailService;
use Illuminate\Support\Facades\Http;

// Postalar servislerin gerçek postalarıyla aynı yapıdadır; adres ve kodlar uydurmadır

function rockstarMail(string $code = '111222', string $to = 'gamer@example.test'): array
{
    $filler = str_repeat("\u{034F} \u{200C} \u{00A0}", 6);

    return ['from' => 'noreply@rockstargames.com', 'to' => $to, 'text' => "{$code}{$filler}\r\n\r\nRockstar Games\r\n\r\nEmail Verification Code\r\n\r\nEnter this code on the identity verification screen:\r\n\r\n\r\n{$code}\r\n\r\nThis code will expire shortly. 622 Broadway, New York, NY USA 10012."];
}

function eaMail(string $code = '012345', string $to = 'gamer@example.test'): array
{
    return ['from' => 'EA@e.ea.com', 'to' => $to, 'text' => "\n https://click.e.ea.com/?qs=ABl7ImQiOjUxMDgs123456 \nYour EA Security Code:\n \n \n{$code}\n \n If this email was unexpected, you can\nreport it to us . we recommend changing your password\n 209 Redwood Shores Parkway, Redwood City, CA 94065, USA"];
}

function ubisoftMail(string $code = '098765', string $to = 'gamer@example.test'): array
{
    return ['from' => 'updates@account.ubisoft.com', 'to' => $to, 'text' => "Hi,\n\nHere is a temporary security code for your Ubisoft Account. It can only be used once within the next 4 minutes, after which it will expire:\n\n{$code}\n\nPlease change your password (https://www.ubisoft.com/en-us/account/security-settings) as soon as possible."];
}

/** Epic'in postası Türkçe ve yalnızca HTML'dir. */
function epicMail(string $code = '654321', string $to = 'gamer@example.test', string $template = 'acct_twofactor_code', string $help = '-a3218'): array
{
    return ['from' => 'noreply@acct-auth.epicgames.com', 'to' => $to, 'html' => "<html><head><style>.a{color:#313131}</style></head><!-- Simple assign 'lang' = event.{$template}.lang (removed), don't change --><body><table><tr><td bgcolor=\"#595959\"><p>\n\t\tİki Aşamalı Oturum Açma Kodun:\n\t</p></td></tr><tr><td><p style=\"color:#000001\">\n\n\t\t\t{$code}\n\n\t</p></td></tr><tr><td>Merhaba Ada, <a href=\"https://www.epicgames.com/help/tr/iki-asamali{$help}?lang=tr\">Daha fazla</a> Cary, 27518 USA</td></tr></table></body></html>"];
}

function emailLogin(string $platform, string $email = 'gamer@example.test'): Account
{
    return makeAccount(makeStore(), ['platform_name' => $platform, 'username' => $email]);
}

test('the code of each service is read from its mail', function (string $platform, array $mail, string $code) {
    fakeMailbox([$mail]);

    expect(app(LoginMailService::class)->latestCode(emailLogin($platform, 'Gamer@example.test')))->toBe($code);
})->with([
    'Rockstar' => ['Rockstar', fn () => rockstarMail(), '111222'],
    'EA' => ['EA App', fn () => eaMail(), '012345'],
    'Ubisoft' => ['Ubisoft Connect', fn () => ubisoftMail(), '098765'],
    'Epic Games' => ['Epic Games', fn () => epicMail(), '654321'],
    'Epic Games, without comments' => ['Epic Games', fn () => epicMail(template: 'x'), '654321'],
]);

test('a mail that is not a login code for this account gives no code', function (string $platform, array $mail) {
    fakeMailbox([$mail]);

    expect(fn () => app(LoginMailService::class)->latestCode(emailLogin($platform)))->toThrow(KeyException::class, 'No login code found');
})->with([
    'sent to another account' => ['EA App', fn () => eaMail(to: 'gamer2@example.test')],
    'sent to a longer address' => ['EA App', fn () => eaMail(to: 'other.gamer@example.test')],
    'an address that only looks like EA' => ['EA App', fn () => [...eaMail(), 'from' => 'ea@e.ea.com.evil.test']],
    'another service' => ['Rockstar', fn () => eaMail()],
    'no number on its own line' => ['Rockstar', fn () => [...rockstarMail(), 'text' => 'Order 123456 is ready, color #313131']],
    'only colours in the html' => ['Ubisoft Connect', fn () => [...ubisoftMail(), 'text' => '', 'html' => '<td bgcolor="#313131"><p style="color: #595959">Hello</p></td>']],
    'another mail of Epic' => ['Epic Games', fn () => epicMail(template: 'acct_email_change', help: '')],
    'older than 15 minutes' => ['EA App', fn () => [...eaMail(), 'date' => now()->subMinutes(16)]],
    'an Ubisoft code that has expired' => ['Ubisoft Connect', fn () => [...ubisoftMail(), 'date' => now()->subMinutes(5)]],
]);

test('accounts that share a mailbox get the code sent to their own address', function () {
    fakeMailbox([eaMail('111111', 'one@example.test'), eaMail('222222', 'two@example.test'), eaMail('333333', 'one@example.test')]);

    expect(app(LoginMailService::class)->latestCode(emailLogin('EA App', 'one@example.test')))->toBe('333333')
        ->and(app(LoginMailService::class)->latestCode(emailLogin('EA App', 'two@example.test')))->toBe('222222');
});

test('codes of the services are read from outlook mailboxes too', function () {
    config(['guard.mailbox.microsoft_client_id' => 'client-id']);
    Http::preventStrayRequests();
    $mail = fn (array $mail) => ['toRecipients' => [['emailAddress' => ['address' => $mail['to']]]], 'body' => ['content' => $mail['html']]];
    Http::fake([
        '*/token' => Http::response(['access_token' => 'access', 'refresh_token' => 'new-token']),
        '*/mailFolders/inbox/messages*' => Http::response(['value' => [['id' => 'm0'], ['id' => 'm1']]]),
        '*/messages/m0?*' => Http::response($mail(epicMail('111111', 'other@example.test'))),
        '*/messages/m1?*' => Http::response($mail(epicMail('222222', 'Gamer@example.test'))),
    ]);
    $account = makeAccount(makeStore(), ['platform_name' => 'Epic Games', 'username' => 'gamer@example.test', 'email' => 'codes@hotmail.com', 'password' => null]);
    $account->mailbox->forceFill(['token' => 't', 'token_at' => now(), 'address' => 'codes@hotmail.com'])->save();

    expect(app(MicrosoftMailService::class)->enabled())->toBeTrue()
        ->and(app(LoginMailService::class)->latestCode($account))->toBe('222222');
    // Aksi halde Microsoft, postanın türünü gösteren izleri ayıklayabilir
    Http::assertSent(fn ($request) => str_contains($request->url(), '/messages/m1') && $request->hasHeader('Prefer', 'outlook.allow-unsafe-html'));
});

test('the service is known from the name of the platform', function (?string $platform, ?LoginService $service) {
    expect(LoginService::forPlatform($platform))->toBe($service);
})->with([
    [null, LoginService::Steam],
    ['STEAM', LoginService::Steam],
    ['Rockstar Games', LoginService::Rockstar],
    ['EA App', LoginService::EA],
    ['Ubisoft Connect', LoginService::Ubisoft],
    ['Epic Games', LoginService::Epic],
    ['Xbox', null],
    ['Easy Games', null],
]);
