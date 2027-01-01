<?php

use App\Mail\OtpMail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/** Giriş kodu ister ve gönderilen kodu döndürür. */
function requestLoginCode($test, string $email): string
{
    Mail::fake();
    $test->post('/store/send-code', ['admin_email' => $email])->assertRedirect('/store/verify');

    return Mail::sent(OtpMail::class)->last()->code;
}

test('a store owner can log in with the code they requested', function () {
    $store = makeStore();
    $code = requestLoginCode($this, $store->admin_email);

    $this->post('/store/verify-otp', ['otp_code' => $code])->assertRedirect('/store/dashboard');
    $this->assertAuthenticatedAs($store);
});

test('a code is useless in a session that did not request it', function () {
    $code = requestLoginCode($this, makeStore(['superadmin' => true])->admin_email);

    $this->flushSession();
    $this->post('/store/verify-otp', ['otp_code' => $code]);

    $this->assertGuest();
});

test('a code sent to one store cannot log in from a session that requested another store', function () {
    $victim = makeStore(['superadmin' => true]);
    $attacker = makeStore();

    $victimCode = requestLoginCode($this, $victim->admin_email);
    $this->flushSession();
    $attackerCode = requestLoginCode($this, $attacker->admin_email);

    if ($victimCode === $attackerCode) {
        $this->markTestSkipped('Aynı kod üretildi.');
    }

    $this->post('/store/verify-otp', ['otp_code' => $victimCode]);
    $this->assertGuest();
});

test('a code works only once', function () {
    $code = requestLoginCode($this, makeStore()->admin_email);
    $session = session()->all();

    $this->post('/store/verify-otp', ['otp_code' => $code]);
    $this->assertAuthenticated();

    auth()->logout();
    $this->flushSession();
    $this->withSession($session)->post('/store/verify-otp', ['otp_code' => $code]);
    $this->assertGuest();
});

test('a code dies after five wrong attempts', function () {
    $code = requestLoginCode($this, makeStore()->admin_email);
    $wrong = $code === '000000' ? '111111' : '000000';

    foreach (range(1, 5) as $ignored) {
        $this->post('/store/verify-otp', ['otp_code' => $wrong]);
    }
    $this->post('/store/verify-otp', ['otp_code' => $code]);

    $this->assertGuest();
});

test('a code expires after three minutes', function () {
    $code = requestLoginCode($this, makeStore()->admin_email);

    $this->travel(4)->minutes();
    $this->post('/store/verify-otp', ['otp_code' => $code]);

    $this->assertGuest();
});

test('the code is never stored in plain text', function () {
    $store = makeStore();
    $code = requestLoginCode($this, $store->admin_email);

    expect(json_encode([$store->fresh()->getAttributes(), session()->all(), Cache::getStore()->all()]))->not->toContain($code);
});

test('the login form does not reveal whether an email is registered', function () {
    Mail::fake();
    $store = makeStore();

    $known = $this->post('/store/send-code', ['admin_email' => $store->admin_email]);
    $knownMessage = session('success');
    $this->flushSession();
    $unknown = $this->post('/store/send-code', ['admin_email' => 'nobody@example.test']);

    expect($unknown->headers->get('Location'))->toBe($known->headers->get('Location'))
        ->and(session('success'))->toBe($knownMessage)
        ->and(session('errors'))->toBeNull();
    Mail::assertSentCount(1);
});

test('one mailbox cannot be flooded with codes', function () {
    Mail::fake();
    $store = makeStore();

    foreach (range(1, 40) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.$i])
            ->post('/store/send-code', ['admin_email' => $store->admin_email]);
    }

    expect(Mail::sent(OtpMail::class)->count())->toBeLessThanOrEqual(15);
});

test('a new code can be asked for after a wrong one', function () {
    $store = makeStore();
    requestLoginCode($this, $store->admin_email);

    $this->get('/store/verify')->assertSee('Send the code again');
    $this->post('/store/verify-otp', ['otp_code' => '000000']);
    $this->get('/store/verify')->assertSee('Send the code again')->assertSee($store->admin_email);
});
