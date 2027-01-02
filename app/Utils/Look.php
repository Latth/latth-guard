<?php

namespace App\Utils;

use App\Enums\Theme;

/** Bir müşteri sayfasının görünümü: tema, vurgu rengi ve hareket. ThemeService hazırlar. */
final readonly class Look
{
    public function __construct(
        public Theme $theme = Theme::Plain,
        public ?string $accent = null,
        public bool $motion = true,
        public bool $isPreview = false,
    ) {}

    /** Temanın bir sayfası ya da parçası: store, home, account, code-box */
    public function view(string $name): string
    {
        return "themes.{$this->theme->value}.{$name}";
    }

    public function isPlain(): bool
    {
        return $this->theme === Theme::Plain;
    }

    /** @return list<string> Sayfanın Vite dosyaları */
    public function assets(): array
    {
        return array_values(array_filter(['resources/css/app.css', $this->theme->stylesheet(), 'resources/js/app.js']));
    }

    /** <html> etiketine yazılan renkler. Yalnızca Theme içindeki değerlerden oluşur. */
    public function style(): string
    {
        $accents = $this->theme->accents();
        $accent = isset($accents[$this->accent]) ? $this->accent : $this->theme->defaultAccent();

        return "--color-brass: {$accent}; --color-ink: {$accents[$accent]['ink']}; --color-highlight: {$accents[$accent]['highlight']}";
    }
}
