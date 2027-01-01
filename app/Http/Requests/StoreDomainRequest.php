<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\CleansDomain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDomainRequest extends FormRequest
{
    use CleansDomain;

    public function rules(): array
    {
        return [
            'custom_domain' => ['nullable', 'string', 'max:255', self::DOMAIN_RULE, Rule::unique('stores')->ignore($this->route('store'))],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->cleanDomain('custom_domain');
    }
}
