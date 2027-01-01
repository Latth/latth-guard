<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\CleansDomain;
use Illuminate\Foundation\Http\FormRequest;

class ApiKeyRequest extends FormRequest
{
    use CleansDomain;

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'allowed_domain' => ['nullable', 'string', 'max:255', self::DOMAIN_RULE],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->cleanDomain('allowed_domain');
    }
}
