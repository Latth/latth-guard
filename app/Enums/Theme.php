<?php

namespace App\Enums;

/**
 * Müşteri sayfalarının temaları. Yeni tema: buraya bir case, resources/views/themes/<değer> içine sayfaları,
 * resources/css/themes/<değer>.css dosyası (vite.config.js listesine de) ve public/images/themes/<değer>.webp resmi eklenir.
 */
enum Theme: string
{
    case Plain = 'plain';
    case Stage = 'stage';
    case Arena = 'arena';
    case Showcase = 'showcase';

    public function label(): string
    {
        return match ($this) {
            self::Plain => __('Plain'),
            self::Stage => __('Stage'),
            self::Arena => __('Arena'),
            self::Showcase => __('Showcase'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Plain => __('Dark, calm and fast.'),
            self::Stage => __('Game pictures that fill the screen, like a cinema.'),
            self::Arena => __('Bold blocks, slanted cuts and very large letters.'),
            self::Showcase => __('Bright, round and cheerful boxes.'),
        };
    }

    /**
     * Seçilebilen vurgu renkleri; ilki temanın kendi rengidir.
     * ink: rengin üstündeki yazı, highlight: zemin üstündeki vurgulu yazı. Okunurluklarını ThemeTest denetler.
     *
     * @return array<string, array{ink: string, highlight: string}>
     */
    public function accents(): array
    {
        return match ($this) {
            self::Plain => [
                '#ffc845' => ['ink' => '#1e1704', 'highlight' => '#ffc845'],
                '#8ccdf3' => ['ink' => '#0a2230', 'highlight' => '#8ccdf3'],
                '#8fe0b6' => ['ink' => '#0b2419', 'highlight' => '#8fe0b6'],
                '#ffa394' => ['ink' => '#2e0f0a', 'highlight' => '#ffa394'],
                '#edf3f1' => ['ink' => '#0f1719', 'highlight' => '#edf3f1'],
            ],
            self::Stage => [
                '#355fef' => ['ink' => '#ffffff', 'highlight' => '#ffc766'],
                '#ffc766' => ['ink' => '#1d1405', 'highlight' => '#ffc766'],
                '#0f9d7a' => ['ink' => '#03110d', 'highlight' => '#7de8c8'],
                '#d33a5e' => ['ink' => '#ffffff', 'highlight' => '#ffb0c0'],
                '#eef2fb' => ['ink' => '#07090f', 'highlight' => '#eef2fb'],
            ],
            self::Arena => [
                '#ff5122' => ['ink' => '#170903', 'highlight' => '#ff7a50'],
                '#ffd21f' => ['ink' => '#170903', 'highlight' => '#ffd21f'],
                '#35d07f' => ['ink' => '#04150b', 'highlight' => '#35d07f'],
                '#4aa8ff' => ['ink' => '#04101c', 'highlight' => '#7cc0ff'],
                '#f6f3ee' => ['ink' => '#170903', 'highlight' => '#f6f3ee'],
            ],
            self::Showcase => [
                '#d4145a' => ['ink' => '#ffffff', 'highlight' => '#c01150'],
                '#1d5fd1' => ['ink' => '#ffffff', 'highlight' => '#1d5fd1'],
                '#0b7d4f' => ['ink' => '#ffffff', 'highlight' => '#08653f'],
                '#b8450a' => ['ink' => '#ffffff', 'highlight' => '#a13a06'],
                '#191536' => ['ink' => '#ffffff', 'highlight' => '#191536'],
            ],
        };
    }

    public function defaultAccent(): string
    {
        return array_key_first($this->accents());
    }

    /** Zemin rengi; telefonlarda tarayıcının çubuğu da bu renk olur. */
    public function ground(): string
    {
        return match ($this) {
            self::Plain => '#0f1719',
            self::Stage => '#07090f',
            self::Arena => '#131216',
            self::Showcase => '#eceff8',
        };
    }

    /** Kendiliğinden hareket eden görseli ya da yazısı var mı? Yoksa hareket ayarı gösterilmez. */
    public function moves(): bool
    {
        return in_array($this, [self::Stage, self::Arena], true);
    }

    /** Sade temanın görünümü app.css'in kendisidir, ek dosyası yoktur. */
    public function stylesheet(): ?string
    {
        return $this === self::Plain ? null : "resources/css/themes/{$this->value}.css";
    }

    public function preview(): string
    {
        return asset("images/themes/{$this->value}.webp");
    }
}
