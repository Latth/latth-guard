<?php

use App\Models\AccountReport;
use App\Models\ApiKey;
use App\Models\Customer;
use App\Models\DealerApplication;
use App\Models\Notification;
use App\Models\Platform;
use App\Models\PredefinedEvent;
use App\Models\Setting;
use App\Models\Store;
use App\Models\StoreEvent;
use App\Models\StoreReview;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Bütün kayıt türlerinden birer tane olan mağaza ve kayıtların rota parametreleri. */
function victimStore(): array
{
    $store = makeStore(['superadmin' => true, 'admin_email' => 'victim-mail@example.test', 'ref_code' => 'VICTIMREF']);
    $account = makeAccount($store, ['username' => 'victim_user', 'steam_password' => 'victim-pass', 'password' => 'victim-mailpass', 'notes' => 'victim-note', 'totp_secret' => 'VICTIMSECRET2345']);
    makeLinkedLogin($account, ['username' => 'victim-second@example.test', 'password' => 'victim-secondpass', 'totp_secret' => 'VICTIMSECRET2345']);
    $customer = Customer::create(['name' => 'v', 'username' => 'victim_customer', 'password' => 'secret123']);
    Setting::create(['name' => 'theme', 'value' => 'stage']);
    $key = makeKey($store, ['use_key' => 'VICTIM-KEY', 'customer_id' => $customer->id, 'max_accounts' => 3], $account);

    return [$store, [
        'account' => $account->id,
        'mailbox' => $account->mailbox_id,
        'key' => $key->id,
        'customer' => $customer->id,
        'store' => $store->id,
        'dealer' => makeStore(['parent_store_id' => $store->id])->id,
        'application' => DealerApplication::create(['ref_code' => 'X', 'invited_by_store_id' => $store->id, 'store_name' => 'D', 'admin_email' => 'victim-dealer@example.test', 'status' => 'pending'])->id,
        'report' => AccountReport::create(['store_id' => $store->id, 'use_key' => 'VICTIM-KEY', 'urgency' => 1, 'description' => 'victim-report', 'status' => 1])->id,
        'event' => StoreEvent::create(['store_id' => $store->id, 'title' => 't', 'content' => 'c'])->id,
        'review' => StoreReview::create(['store_id' => $store->id, 'reviewer_name' => 'a', 'rating' => 5, 'review_text' => 'r'])->id,
        'apiKey' => ApiKey::issue($store, 'victim-api')[0]->id,
        'notification' => Notification::create(['title' => 'n', 'content' => 'c', 'public' => false, 'status' => 1])->id,
        'platform' => Platform::create(['name' => 'P', 'slug' => 'p', 'active' => true])->id,
        'predefined' => PredefinedEvent::create(['title' => 'e', 'description' => 'd'])->id,
        'slug' => $store->slug,
        'status' => 3,
        'locale' => 'tr',
        'token' => 'nope',
        'theme' => 'arena',
    ]];
}

/** Verilen satırların şu anki içeriği; satırlar verilmezse tablolardaki her şey. */
function databaseRows(?array $ids = null): array
{
    $tables = array_diff(Schema::getTableListing(schemaQualified: false), ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs']);

    return collect($tables)->filter(fn ($table) => Schema::hasColumn($table, 'id'))->mapWithKeys(fn ($table) => [
        $table => DB::table($table)->when($ids, fn ($query) => $query->whereIn('id', $ids[$table]))->orderBy('id')->get()->keyBy('id')->map(fn ($row) => (array) $row)->all(),
    ])->all();
}

test('no route gives a stranger data or control over another store', function (string $role) {
    Mail::fake();
    $this->withoutMiddleware(ThrottleRequests::class);
    [$victim, $parameters] = victimStore();

    match ($role) {
        'visitor' => null,
        'customer' => $this->actingAs(Customer::create(['name' => 'c', 'username' => 'stranger', 'password' => 'secret123']), 'customer'),
        'store' => $this->actingAs(makeStore()),
        'dealer' => $this->actingAs(Store::find($parameters['dealer'])),
    };

    // actingAs varsayılan girişi de değiştirir; gerçek isteklerde varsayılan hep mağazadır
    auth()->shouldUse('web');
    $before = databaseRows();
    $ids = array_map(array_keys(...), $before);
    // Mağaza ve bayi API'yi kendi anahtarıyla dener
    $headers = in_array($role, ['store', 'dealer']) ? apiHeaders(auth()->user()) : [];
    $tried = 0;

    foreach (Route::getRoutes() as $route) {
        if ($route->isFallback || preg_match('#^(up|storage|_|sanctum)#', $route->uri())) {
            continue;
        }

        $url = '/'.preg_replace_callback('/\{(\w+)\??\}/', fn ($match) => $parameters[$match[1]], $route->uri());
        $name = "{$role}: {$route->methods()[0]} {$url}";

        // Çıkış, sonraki istekleri başka bir role çevirirdi
        if (str_contains($url, 'logout')) {
            continue;
        }

        // GET değerleri adrese, oradan da yönlendirmelere geçer; aranan gizli değerler burada verilmez
        $input = $route->methods()[0] === 'GET' ? ['account' => $parameters['account'], 'edit' => $parameters['notification'], 'search' => 'v'] : [
            'title' => 'hacked', 'username' => 'hacked', 'email_code' => '0', 'content' => 'hacked', 'name' => 'hacked',
            'account_id' => $parameters['account'], 'max_accounts' => 9, 'max_keys' => 9, 'max_generate' => 9, 'quantity' => 1,
            'tier' => 'gold', 'min_tier' => 'gold', 'action' => 'enable_all', 'custom_domain' => 'evil.example.test',
            'code' => 'WRONG', 'use_key' => 'VICTIM-KEY', 'slot_id' => 1, 'prefix' => 'X', 'superadmin' => 1, 'store_id' => $victim->id, 'mailbox_id' => $parameters['mailbox'], 'email' => 'hacked@example.test', 'password' => 'hacked',
        ];
        $response = $this->call($route->methods()[0], $url, $input, server: $this->transformHeadersToServerVars($headers));
        $tried++;

        expect($response->baseResponse->getStatusCode())->toBeLessThan(500, $name);

        $content = $response->baseResponse instanceof StreamedResponse ? $response->streamedContent() : (string) $response->baseResponse->getContent();

        foreach (['victim_user', 'victim-pass', 'victim-mailpass', 'victim-note', 'victim-second', 'VICTIMSECRET', 'VICTIM-KEY', 'victim-mail@', 'victim-dealer@', 'victim-report', 'VICTIMREF', 'victim_customer', 'victim-api'] as $secret) {
            expect(str_contains($content, $secret))->toBeFalse("{$name} shows {$secret}");
        }

        expect(databaseRows($ids) == $before)->toBeTrue("{$name} changed a record");
        expect(Store::where('superadmin', true)->count())->toBe(1, $name);
    }

    expect($tried)->toBeGreaterThan(80);
})->with(['visitor', 'customer', 'store', 'dealer']);

test('user input never becomes part of an sql statement', function () {
    Mail::fake();
    Http::fake();
    $this->withoutMiddleware(ThrottleRequests::class);
    [$store, $parameters] = victimStore();
    $customer = Customer::find($parameters['customer']);
    $headers = $this->transformHeadersToServerVars(apiHeaders($store));
    $payload = "zap' AND '1'='1' -- ";
    $fields = ['mailbox_id', 'login', 'type', 'app', 'max_codes', 'linked_platform_name', 'linked_username', 'linked_mailbox_id', 'linked_steam_password', 'linked_email', 'linked_totp_secret', 'store_name', 'slug', 'contact_email', 'contact_whatsapp', 'contact_discord', 'contact_website', 'title', 'username', 'steam_password', 'email', 'password', 'password_confirmation', 'notes', 'search', 'status', 'ref', 'ref_code', 'code', 'use_key', 'account_id', 'slot_id', 'prefix', 'content', 'name', 'custom_domain', 'reviewer_name', 'review_text', 'store_name', 'admin_email', 'message', 'otp_code', 'description', 'contact', 'purchase_source', 'platform_name', 'tier'];
    $valid = ['store_name' => 's', 'slug' => 'new-slug', 'title' => 't', 'username' => 'u', 'email_code' => '0', 'has_linked' => '1', 'linked_platform_name' => 'Rockstar', 'linked_username' => 'l', 'login' => 'main', 'type' => 'totp', 'content' => 'c', 'name' => 'n', 'account_id' => $parameters['account'], 'use_key' => 'VICTIM-KEY', 'code' => 'VICTIM-KEY', 'slot_id' => 1, 'quantity' => 1, 'ref_code' => 'VICTIMREF', 'store_name' => 's', 'admin_email' => 'a@example.test', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'urgency' => 1, 'description' => 'd', 'reviewer_name' => 'r', 'rating' => 5, 'review_text' => 'r', 'otp_code' => '123456'];
    $statements = [];
    DB::listen(function ($query) use (&$statements) {
        $statements[$query->sql] = true;
    });

    foreach (Route::getRoutes() as $route) {
        if ($route->isFallback || preg_match('#^(up|storage|_|sanctum)|logout|\{store\}$#', $route->uri())) {
            continue;
        }

        $method = $route->methods()[0];
        $url = '/'.preg_replace_callback('/\{(\w+)\??\}/', fn ($match) => $parameters[$match[1]], $route->uri());

        foreach ($fields as $field) {
            DB::beginTransaction();
            auth()->guard('customer')->setUser($customer);
            auth()->guard('web')->setUser($store->fresh());
            $status = $this->withSession(['customer_code_info' => ['use_key' => 'VICTIM-KEY']])
                ->call($method, $url, [...($method === 'GET' ? [] : $valid), $field => $payload], server: $headers)
                ->baseResponse->getStatusCode();
            DB::rollBack();

            expect($status)->not->toBe(500, "{$method} {$url} {$field}");
        }
    }

    expect(count($statements))->toBeGreaterThan(100)
        ->and(array_filter(array_keys($statements), fn ($sql) => stripos($sql, 'zap') !== false))->toBe([]);
});
