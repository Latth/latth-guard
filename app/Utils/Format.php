<?php

namespace App\Utils;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/** Sayfalarda görünen sayı ve tarihler; biçim seçili dile göre değişir. */
class Format
{
    public static function number(int|float $value, int $decimals = 0): string
    {
        // Ondalık ve binlik ayırıcı
        [$decimal, $thousands] = match (app()->getLocale()) {
            'tr', 'de', 'es', 'it', 'pt', 'nl', 'id' => [',', '.'],
            'fr', 'ru', 'uk', 'pl', 'cs' => [',', "\u{00A0}"],
            default => ['.', ','],
        };

        return number_format($value, $decimals, $decimal, $thousands);
    }

    public static function percent(int $value): string
    {
        return app()->getLocale() === 'tr' ? '%'.$value : $value.'%';
    }

    /** 12 Mar 2027 */
    public static function date(?DateTimeInterface $date): string
    {
        // Çince, Japonca ve Korecede yıl başta yazılır
        $format = in_array(app()->getLocale(), ['zh', 'zh_TW', 'ja', 'ko'], true) ? 'll' : 'D MMM YYYY';

        return $date ? Carbon::instance($date)->isoFormat($format) : '';
    }

    /** Son bir haftada "2 saat önce", daha eskisinde tarih. */
    public static function ago(?DateTimeInterface $date): string
    {
        if (! $date) {
            return '';
        }

        $date = Carbon::instance($date);

        return $date->gt(now()->subWeek()) ? $date->diffForHumans() : self::date($date);
    }
}
