<?php

use App\Models\Store;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->store = makeStore(['store_name' => 'Nova', 'slug' => 'nova']);
    $this->actingAs($this->store);
});

/** Gerçek dosya: türü, UploadedFile::fake() gibi adından değil içeriğinden anlaşılır. */
function uploadedFile(string $name, string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'logo');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, test: true);
}

function pngFile(string $name = 'logo.png', int $padding = 0): UploadedFile
{
    return uploadedFile($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==').str_repeat("\0", $padding));
}

function saveSettings(array $changes = [])
{
    return test()->put('/store/settings', ['store_name' => 'Nova', 'slug' => 'nova', ...$changes]);
}

test('a store changes what its customers see', function () {
    $account = makeAccount($this->store);
    $key = makeKey($this->store, account: $account);
    $this->get('/store/settings')->assertOk()->assertSee($this->store->admin_email);
    $this->get('/nova')->assertOk()->assertDontSee('wa.me');

    saveSettings([
        'store_name' => 'Nova Oyun', 'slug' => ' Nova Oyun Dünyası! ', 'contact_whatsapp' => '+90 (555) 123-45 67',
        'contact_discord' => 'discord.gg/abc123', 'contact_email' => 'help@nova.test', 'contact_website' => 'nova.test/shop',
    ])->assertSessionHasNoErrors()->assertSessionHas('success');

    expect($this->store->fresh())->slug->toBe('nova-oyun-dunyasi')->contact_whatsapp->toBe('905551234567');
    $this->get('/nova')->assertRedirect('/');

    foreach ([$this->get('/nova-oyun-dunyasi'), $this->withSession(['customer_code_info' => ['use_key' => $key->use_key]])->get('/account-details')] as $page) {
        $page->assertOk()->assertSee('Nova Oyun')->assertSee('https://wa.me/905551234567')->assertSee('https://discord.gg/abc123')
            ->assertSee('mailto:help@nova.test')->assertSee('https://nova.test/shop')->assertDontSee($this->store->admin_email);
    }

    // Boş bırakılan bilgi kaldırılır
    saveSettings(['slug' => 'nova-oyun-dunyasi', 'contact_whatsapp' => '', 'contact_discord' => '', 'contact_email' => '', 'contact_website' => '']);
    expect($this->store->fresh()->contactLinks())->toBe([]);
});

test('wrong contact details are refused', function (string $field, string $value) {
    saveSettings([$field => $value])->assertSessionHasErrors($field);
})->with([
    ['contact_whatsapp', '0555 123 45 67'],
    ['contact_whatsapp', 'call me'],
    ['contact_discord', 'https://evil.test/discord.gg/x'],
    ['contact_discord', 'nova#1234'],
    ['contact_website', 'javascript:alert(1)'],
    ['contact_email', 'nova'],
    ['store_name', ''],
]);

test('an address that belongs to the site or another store is refused', function (string $slug) {
    makeStore(['slug' => 'taken']);

    saveSettings(['slug' => $slug])->assertSessionHasErrors('slug');
    expect($this->store->fresh()->slug)->toBe('nova');
})->with(['taken', 'TAKEN', 'store', 'superadmin', 'api', 'account-details', 'logo', 'up', 'www', 'mail', 'x', '!!!', '']);

test('an old address that breaks the rules can stay', function () {
    $this->store->update(['slug' => 'x']);

    saveSettings(['slug' => 'x', 'store_name' => 'New'])->assertSessionHasNoErrors();
    expect($this->store->fresh())->slug->toBe('x')->store_name->toBe('New');
});

test('a logo is uploaded, replaced and removed', function () {
    saveSettings(['logo' => pngFile()])->assertSessionHasNoErrors();
    $first = $this->store->fresh();
    $url = $first->logoUrl();

    Storage::disk('local')->assertExists($first->logo);
    $this->get('/nova')->assertSee($url);

    $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Cache-Control'))->toContain('public')->toContain('max-age=31536000')
        ->and($response->headers->getCookies())->toBe([]);

    saveSettings(['logo' => pngFile()]);
    $second = $this->store->fresh();
    expect($second->logoUrl())->not->toBe($url);
    Storage::disk('local')->assertMissing($first->logo)->assertExists($second->logo);

    saveSettings(['remove_logo' => 1]);
    expect($this->store->fresh()->logo)->toBeNull();
    Storage::disk('local')->assertMissing($second->logo);
    $this->get($url)->assertNotFound();
});

test('only small pictures are accepted as a logo', function (UploadedFile $file) {
    saveSettings(['logo' => $file])->assertSessionHasErrors('logo');
    expect($this->store->fresh()->logo)->toBeNull()->and(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'svg' => fn () => uploadedFile('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
    'html named png' => fn () => uploadedFile('logo.png', '<html><script>alert(1)</script></html>'),
    'php' => fn () => uploadedFile('logo.php', '<?php echo 1;'),
    'too large' => fn () => pngFile(padding: 600 * 1024),
]);

test('a php file with picture content is stored as a picture', function () {
    saveSettings(['logo' => pngFile('shell.php')]);

    expect((string) $this->store->fresh()->logo)->not->toContain('php');
});

test('the form changes nothing but the settings', function () {
    saveSettings(['superadmin' => 1, 'admin_email' => 'x@evil.test', 'custom_domain' => 'evil.test', 'max_generate' => 5, 'logo' => 'logos/other.png', 'tier' => 'gold']);
    saveSettings(['superadmin' => 1, 'admin_email' => 'x@evil.test', 'custom_domain' => 'evil.test', 'max_generate' => 5, 'tier' => 'gold']);

    expect($this->store->fresh()->only(['superadmin', 'admin_email', 'custom_domain', 'max_generate', 'logo', 'tier']))
        ->toBe(['superadmin' => false, 'admin_email' => $this->store->admin_email, 'custom_domain' => null, 'max_generate' => null, 'logo' => null, 'tier' => 'bronze']);
});

test('the logo of a deleted store is deleted', function () {
    saveSettings(['logo' => pngFile()]);
    $logo = $this->store->fresh()->logo;

    $this->actingAs(makeStore(['superadmin' => true]))->delete("/superadmin/stores/{$this->store->id}");

    expect(Store::find($this->store->id))->toBeNull();
    Storage::disk('local')->assertMissing($logo);
});
