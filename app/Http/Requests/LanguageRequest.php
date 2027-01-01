<?php

namespace App\Http\Requests;

use App\Services\LanguageService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** Yeni dil: listeden seçilir ya da kodu ve adı yazılır. */
class LanguageRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'language_code' => ['bail', 'required', 'string', 'max:12', 'regex:/^[a-z]{2,3}(_[A-Z][A-Za-z]{1,3})?$/', function (string $attribute, string $value, Closure $fail) {
                if (app(LanguageService::class)->all()->keys()->contains(fn ($code) => strcasecmp($code, $value) === 0)) {
                    $fail(__('This language already exists.'));
                }
            }],
            'language_name' => 'required|string|max:60',
        ];
    }

    public function attributes(): array
    {
        return ['language_code' => __('Language code'), 'language_name' => __('Name in the menu')];
    }

    /** "PT-br" gibi yazımlar pt_BR olur */
    protected function prepareForValidation(): void
    {
        $choice = (string) $this->input('choice');
        $suggested = app(LanguageService::class)->suggestions()[$choice] ?? null;
        [$code, $region] = [...explode('_', str_replace('-', '_', trim((string) $this->input('language_code'))), 2), ''];
        $code = strtolower($code);

        if ($region !== '') {
            $code .= '_'.(strlen($region) === 2 ? strtoupper($region) : ucfirst(strtolower($region)));
        }

        $this->merge($suggested ? ['language_code' => $choice, 'language_name' => $suggested] : ['language_code' => $code]);
    }
}
