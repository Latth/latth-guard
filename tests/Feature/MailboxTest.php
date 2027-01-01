<?php

use App\Models\Account;
use App\Models\Mailbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->store = makeStore();
    $this->actingAs($this->store);
    $this->form = ['title' => 'Game', 'username' => 'u1', 'email_code' => '1'];
});

test('a mailbox typed once can be picked for the next account', function () {
    $this->get('/store/add-account')->assertOk();
    $this->post('/store/accounts/store-account', [...$this->form, 'mailbox_id' => 'new', 'email' => ' Codes@Gmail.com ', 'password' => 'app-pass'])
        ->assertSessionHasNoErrors()->assertRedirect('/store/accounts');
    $mailbox = Mailbox::sole();

    $this->get('/store/add-account')->assertSee('codes@gmail.com')->assertDontSee('app-pass');
    $this->post('/store/accounts/store-account', [...$this->form, 'username' => 'u2', 'mailbox_id' => $mailbox->id])->assertSessionHasNoErrors();

    // Aynı adres yeniden yazılırsa ikinci kutu oluşmaz; yeni şifre geçerli olur
    $this->post('/store/accounts/store-account', [...$this->form, 'username' => 'u3', 'mailbox_id' => 'new', 'email' => 'CODES@gmail.com', 'password' => 'newer-pass']);

    expect(Mailbox::sole())->email->toBe('codes@gmail.com')->password->toBe('newer-pass')
        ->and($mailbox->accounts()->pluck('username')->all())->toBe(['u1', 'u2', 'u3'])
        ->and(DB::table('mailboxes')->value('password'))->not->toContain('newer-pass');
    $this->get('/store/accounts?search=codes@gmail')->assertSee('u1')->assertSee('codes@gmail.com');
});

test('an account whose code comes by email needs a mailbox', function () {
    $post = fn (array $fields) => $this->post('/store/accounts/store-account', [...$this->form, ...$fields]);

    $post([])->assertSessionHasErrors('mailbox_id');
    $post(['mailbox_id' => 'new'])->assertSessionHasErrors('email');
    $post(['mailbox_id' => 'new', 'email' => 'a@gmail.com'])->assertSessionHasErrors('password');
    $post(['mailbox_id' => '999'])->assertSessionHasErrors('mailbox_id');
    $post(['mailbox_id' => 'x'])->assertSessionHasErrors('mailbox_id');
    expect(Account::count())->toBe(0)->and(Mailbox::count())->toBe(0);

    $post(['email_code' => '0'])->assertSessionHasNoErrors();
    expect(Account::sole()->mailbox_id)->toBeNull();
});

test('a store cannot pick or open a mailbox of another store', function () {
    $other = makeAccount(makeStore())->mailbox;
    $mine = makeAccount($this->store);

    $this->post('/store/accounts/store-account', [...$this->form, 'mailbox_id' => $other->id])->assertSessionHasErrors('mailbox_id');
    $this->put("/store/accounts/update/{$mine->id}", [...$this->form, 'mailbox_id' => $other->id])->assertSessionHasErrors('mailbox_id');
    $this->get("/store/mailboxes/{$other->id}/edit")->assertNotFound();
    $this->put("/store/mailboxes/{$other->id}", ['email' => 'x@gmail.com', 'password' => 'x'])->assertNotFound();
    $this->delete("/store/mailboxes/{$other->id}")->assertNotFound();
    $this->get('/store/mailboxes')->assertDontSee($other->email);
    $this->get('/store/add-account')->assertDontSee($other->email);

    // Aynı adresi iki mağaza ayrı ayrı kaydedebilir
    $this->post('/store/mailboxes', ['email' => $other->email, 'password' => 'mine'])->assertSessionHasNoErrors();
    expect($other->fresh()->password)->not->toBe('mine');
});

test('saved mailboxes are changed and deleted', function () {
    $this->post('/store/mailboxes', ['email' => 'a@gmail.com'])->assertSessionHasErrors('password');
    $this->post('/store/mailboxes', ['email' => 'a@gmail.com', 'password' => 'p'])->assertSessionHasNoErrors();
    $this->post('/store/mailboxes', ['email' => 'A@gmail.com', 'password' => 'p'])->assertSessionHasErrors('email');
    $mailbox = Mailbox::sole();
    $account = makeAccount($this->store, ['email' => 'a@gmail.com']);

    // Listedeki kutu, yeni kutu formuna dolmamalı
    $this->get('/store/mailboxes')->assertOk()->assertSee('a@gmail.com')->assertSee('1 account')->assertDontSee('value="a@gmail.com"', false)->assertDontSee('value="p"', false);
    $this->get("/store/mailboxes/{$mailbox->id}/edit")->assertOk();
    $this->put("/store/mailboxes/{$mailbox->id}", ['email' => 'a@gmail.com', 'password' => 'changed'])->assertSessionHasNoErrors();
    expect($account->fresh()->mailbox->password)->toBe('changed');

    $this->delete("/store/mailboxes/{$mailbox->id}")->assertRedirect('/store/mailboxes');
    expect($account->fresh()->mailbox_id)->toBeNull();
    $this->get('/store/accounts')->assertSee('Choose a mailbox');
});

test('the download still has the email and its password', function () {
    makeAccount($this->store, ['email' => 'a@gmail.com', 'password' => 'mail-pw', 'steam_password' => 'steam-pw']);
    makeAccount($this->store, ['email' => null]);

    $rows = json_decode($this->get('/store/accounts/download-json')->streamedContent(), true);

    expect($rows)->toHaveCount(2)
        ->and($rows[0])->toMatchArray(['email' => 'a@gmail.com', 'password' => 'mail-pw', 'steam_password' => 'steam-pw'])
        ->and($rows[1]['email'])->toBeNull();
});

test('mailboxes of existing accounts are moved by the migration', function () {
    // Kendi veritabanında: MySQL'de tablo değişiklikleri testin işlemini bozar
    config(['database.connections.move' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]]);
    $default = DB::getDefaultConnection();
    $file = 'database/migrations/2027_01_01_000010_create_mailboxes_table.php';

    try {
        $this->artisan('migrate', ['--database' => 'move'])->assertSuccessful();
        DB::setDefaultConnection('move');
        (require base_path('database/migrations/2027_01_01_000011_create_linked_logins_tables.php'))->down();
        $migration = require base_path($file);
        $migration->down();
        expect(Schema::hasTable('mailboxes'))->toBeFalse();

        $row = fn (int $store, string $name, ?string $email, array $more = []) => DB::table('accounts')->insertGetId(['store_id' => $store, 'username' => $name, 'email' => $email, 'updated_at' => '2027-01-01 10:00:00', ...$more]);
        foreach ([1, 2] as $id) {
            DB::table('stores')->insert(['id' => $id, 'store_name' => "S{$id}", 'slug' => "s{$id}", 'admin_email' => "s{$id}@example.test"]);
        }
        $a = $row(1, 'a', 'Shared@gmail.com', ['password' => 'old']);
        $b = $row(1, 'b', 'shared@gmail.com', ['password' => 'new', 'updated_at' => '2027-01-02 10:00:00']);
        $c = $row(1, 'c', 'c@hotmail.com', ['mailbox_token' => 'tok', 'mailbox_token_at' => '2027-01-01 09:00:00', 'mailbox_address' => 'c@hotmail.com']);
        $d = $row(1, 'd', null);
        $e = $row(2, 'e', 'shared@gmail.com', ['password' => 'other-store']);
        DB::table('license_keys')->insert(['id' => 1, 'store_id' => 1, 'use_key' => 'K']);
        DB::table('key_slots')->insert(['license_key_id' => 1, 'account_id' => $a, 'used_game' => 'G']);

        $migration->up();

        $mailbox = fn (int $account) => DB::table('mailboxes')->find(DB::table('accounts')->where('id', $account)->value('mailbox_id'));
        expect(DB::table('mailboxes')->count())->toBe(3)
            ->and($mailbox($a)->id)->toBe($mailbox($b)->id)
            ->and($mailbox($a))->email->toBe('shared@gmail.com')->password->toBe('new')
            ->and($mailbox($c))->token->toBe('tok')->address->toBe('c@hotmail.com')
            ->and($mailbox($d))->toBeNull()
            ->and($mailbox($e))->password->toBe('other-store')->store_id->toBe(2)
            ->and(Schema::hasColumn('accounts', 'email'))->toBeFalse()
            // Tablo değişirken anahtarların oyunları kopmamalı
            ->and(DB::table('key_slots')->value('account_id'))->toBe($a);

        $migration->down();
        expect(DB::table('accounts')->where('id', $a)->value('email'))->toBe('shared@gmail.com')
            ->and(DB::table('accounts')->where('id', $c)->value('mailbox_token'))->toBe('tok')
            ->and(DB::table('key_slots')->value('account_id'))->toBe($a);
    } finally {
        DB::setDefaultConnection($default);
        DB::purge('move');
    }
});
