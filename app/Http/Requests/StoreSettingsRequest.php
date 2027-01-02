<?php

namespace App\Http\Requests;

use App\Enums\Theme;
use App\Services\ThemeService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreSettingsRequest extends FormRequest
{
    /** Sayfa adresi alt alan adı da olur (www.site.com); resmî görünen adlar mağazalara verilmez. */
    private const RESERVED = ['www', 'mail', 'smtp', 'imap', 'pop', 'webmail', 'ftp', 'ns1', 'ns2', 'mx', 'cdn', 'static', 'assets', 'admin', 'panel', 'login', 'register', 'support', 'help', 'security', 'status', 'build', 'storage', 'autodiscover', 'autoconfig'];

    public function rules(): array
    {
        $store = $this->user();

        return [
            'store_name' => 'required|string|max:100',
            // Değiştirilmeyen adres, kurallara uymasa da kabul edilir
            'slug' => $this->input('slug') === $store->slug ? 'required' : [
                'bail', 'required', 'string', 'min:2', 'max:63',
                function (string $attribute, string $value, Closure $fail) {
                    if (self::isReserved($value)) {
                        $fail(__('This address is used by the site itself. Choose another one.'));
                    }
                },
                Rule::unique('stores')->ignore($store),
            ],
            // SVG kabul edilmez: içinde betik olabilir. Boyut, nginx'in varsayılan 1 MB istek sınırının altındadır.
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:512',
            'remove_logo' => 'boolean',
            'contact_email' => 'nullable|email|max:255',
            'contact_whatsapp' => ['nullable', 'regex:/^[1-9][0-9]{7,14}$/'],
            'contact_discord' => ['nullable', 'string', 'max:255', 'regex:#^https://(www\.)?(discord\.gg|discord\.com)/[\w./-]+$#'],
            'contact_website' => 'nullable|string|max:255|url:http,https',
            // Seçim kapalıyken gönderilse de kaydedilmez; eski seçim de silinmez
            'theme' => app(ThemeService::class)->storesChoose() ? ['nullable', Rule::enum(Theme::class)] : 'exclude',
        ];
    }

    public function messages(): array
    {
        return [
            'logo.*' => __('Choose a PNG, JPG or WebP picture of at most 512 KB.'),
            'contact_whatsapp.regex' => __('Write the number with its country code, for example +90 555 123 45 67.'),
            'contact_discord.regex' => __('Write the invite link of your server, for example https://discord.gg/abc123.'),
            'contact_website.url' => __('Write a full address, for example https://example.com.'),
        ];
    }

    /** İnsanların yazdığı biçimler düzeltilir: "Nova Games", "+90 (555) ...", "discord.gg/abc". */
    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug'));

        $this->merge([
            'slug' => $slug === $this->user()->slug ? $slug : Str::slug(Str::afterLast(rtrim($slug, '/'), '/')),
            'contact_whatsapp' => preg_replace('/^00|[^0-9a-z]/i', '', trim((string) $this->input('contact_whatsapp'))) ?: null,
            'contact_discord' => $this->withScheme('contact_discord'),
            'contact_website' => $this->withScheme('contact_website'),
        ]);
    }

    private function withScheme(string $field): ?string
    {
        $address = trim((string) $this->input($field));

        return $address === '' || preg_match('#^[a-z][a-z0-9+.-]*:#i', $address) ? ($address ?: null) : 'https://'.$address;
    }

    /** Sitenin kendi sayfalarının ilk parçası (store, account, api...) da adres olamaz. */
    private static function isReserved(string $slug): bool
    {
        return in_array($slug, self::RESERVED, true)
            || collect(Route::getRoutes())->contains(fn ($route) => Str::before($route->uri(), '/') === $slug);
    }
}
