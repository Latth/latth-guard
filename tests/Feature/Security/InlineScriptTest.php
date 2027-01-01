<?php

use Illuminate\Support\Facades\File;

// Blade {{ }} satır içi JavaScript'i korumaz: tarayıcı &#039; karakterini kod çalışmadan önce ' yapar.

const INLINE_PAYLOAD = "x');alert(1);//";

/** Tarayıcının ya da Alpine'ın kod olarak çalıştırdığı öznitelikler (onclick, x-data, @click, :src...). */
function inlineCode(string $html): string
{
    preg_match_all('/\s(?:on\w+|x-[\w:.-]+|[@:][\w:.-]+)="([^"]*)"/', $html, $matches);

    return html_entity_decode(implode("\n", $matches[1]), ENT_QUOTES);
}

test('pages have no inline event handlers', function () {
    foreach (File::allFiles(resource_path('views')) as $file) {
        expect($file->getContents())->not->toMatch('/\son(click|submit|change|load|error|input)=/');
    }
});

test('a store name cannot inject script into the super admin panel', function () {
    $admin = makeStore(['superadmin' => true]);
    makeStore(['store_name' => INLINE_PAYLOAD]);

    $html = $this->actingAs($admin)->get('/superadmin/stores')->assertOk()->assertSee(INLINE_PAYLOAD)->getContent();

    expect(inlineCode($html))->not->toContain(INLINE_PAYLOAD);
});

test('account details cannot inject script into the pages that show them', function () {
    $store = makeStore();
    $key = makeKey($store);
    $account = makeAccount($store, ['title' => INLINE_PAYLOAD, 'username' => INLINE_PAYLOAD, 'steam_password' => INLINE_PAYLOAD, 'rockstar_secret' => INLINE_PAYLOAD]);
    makeSlot($key, $account);

    $customer = $this->withSession(['customer_code_info' => ['use_key' => $key->use_key]])->get('/account-details')->assertOk()->getContent();
    $form = $this->actingAs($store)->get("/store/accounts/{$account->id}/edit")->assertOk()->getContent();

    expect(inlineCode($customer))->toContain('codeTicket')->not->toContain(INLINE_PAYLOAD)
        ->and(inlineCode($form))->toContain('accountForm')->not->toContain(INLINE_PAYLOAD);
});
