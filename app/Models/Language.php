<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Panelde değiştirilen ya da eklenen dil. Hazır dillerin dosyaları lang/ klasöründedir; bkz. LanguageService. */
class Language extends Model
{
    protected $fillable = [
        'code',
        'name',
        'active',
        'is_default',
        'texts',
    ];

    protected $casts = [
        'active' => 'boolean',
        'is_default' => 'boolean',
        'texts' => 'array',
    ];

    protected $attributes = [
        'active' => true,
        'is_default' => false,
    ];

    /** Uygulamayla gelen dil silinemez, yalnızca ilk haline döner. */
    public function isShipped(): bool
    {
        return array_key_exists($this->code, config('guard.locales'));
    }
}
