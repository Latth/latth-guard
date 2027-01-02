<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Bir temanın ayarları; renk yalnızca o temanın listesinden seçilir. */
class ThemeOptionsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'accent' => ['required', 'string', Rule::in(array_keys($this->route('theme')->accents()))],
            'motion' => 'boolean',
        ];
    }

    public function attributes(): array
    {
        return ['accent' => __('Accent colour')];
    }
}
