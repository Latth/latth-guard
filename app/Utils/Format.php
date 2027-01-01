<?php

namespace App\Utils;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/** Sayfalarda görünen sayı ve tarihler; biçim seçili dile göre değişir. */
class Format
{
    public static function number(int|float $value, int $decimals = 0): string
    {
        return app()->getLocale() === 'tr'
            ? number_format($value, $decimals, ',', '.')
            : number_format($value, $decimals);
    }

    public static function percent(int $value): string
    {
        return app()->getLocale() === 'tr' ? '%'.$value : $value.'%';
    }

    /** 12 Mar 2027 */
    public static function date(?DateTimeInterface $date): string
    {
        return $date ? Carbon::instance($date)->isoFormat('D MMM YYYY') : '';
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
