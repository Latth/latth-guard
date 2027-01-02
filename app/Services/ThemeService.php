<?php

namespace App\Services;

use App\Enums\Theme;
use App\Models\Setting;
use App\Models\Store;
use App\Utils\Look;

/**
 * Müşteri sayfalarının teması. Süper yönetici sitenin temasını ve her temanın ayarlarını seçer;
 * izin verirse mağazalar kendi sayfaları için başka bir tema seçebilir.
 */
class ThemeService
{
    /** Önizlenen temanın oturumdaki adı */
    public const PREVIEW = 'theme_preview';

    private const SITE = 'theme';

    private const STORES_CHOOSE = 'theme.stores_choose';

    private const OPTIONS = 'theme.options.';

    /** @var array<string, mixed>|null */
    private ?array $settings = null;

    public function site(): Theme
    {
        return Theme::tryFrom((string) $this->setting(self::SITE)) ?? Theme::Plain;
    }

    public function storesChoose(): bool
    {
        return (bool) $this->setting(self::STORES_CHOOSE);
    }

    /** @return array{accent: string, motion: bool} */
    public function options(Theme $theme): array
    {
        $saved = (array) $this->setting(self::OPTIONS.$theme->value);

        return [
            'accent' => isset($theme->accents()[$saved['accent'] ?? '']) ? $saved['accent'] : $theme->defaultAccent(),
            'motion' => (bool) ($saved['motion'] ?? true),
        ];
    }

    /** Mağazanın kendi sayfaları ve anahtarlarıyla açılan sayfalar onun temasını, diğerleri sitenin temasını kullanır. */
    public function look(?Store $store = null): Look
    {
        $preview = $this->preview();
        $theme = $preview ?? $this->themeOf($store) ?? $this->site();

        return new Look($theme, ...$this->options($theme), isPreview: $preview !== null);
    }

    /** Mağazanın seçtiği tema; seçmediyse ya da seçim kapalıysa null. */
    public function themeOf(?Store $store): ?Theme
    {
        return $store?->theme && $this->storesChoose() ? Theme::tryFrom($store->theme) : null;
    }

    /** Panele girmiş kişinin denediği tema; yalnızca kendi oturumunda görünür. */
    public function preview(): ?Theme
    {
        $theme = Theme::tryFrom((string) session(self::PREVIEW));

        return $theme && auth('web')->check() ? $theme : null;
    }

    public function use(Theme $theme): void
    {
        $this->save(self::SITE, $theme->value);
    }

    public function saveOptions(Theme $theme, string $accent, bool $motion): void
    {
        $this->save(self::OPTIONS.$theme->value, compact('accent', 'motion'));
    }

    public function letStoresChoose(bool $allowed): void
    {
        $this->save(self::STORES_CHOOSE, $allowed);
    }

    private function save(string $name, mixed $value): void
    {
        Setting::updateOrCreate(['name' => $name], ['value' => $value]);
        $this->settings = null;
    }

    private function setting(string $name): mixed
    {
        // Veritabanı çalışmasa da hata sayfaları açılmalı
        $this->settings ??= rescue(fn () => Setting::where('name', 'like', 'theme%')->pluck('value', 'name')->all(), [], false);

        return $this->settings[$name] ?? null;
    }
}
