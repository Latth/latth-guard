<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class PlatformRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100|unique:platforms,name',
            'slug' => 'required|alpha_dash|max:100|unique:platforms,slug',
            'active' => 'boolean',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => Str::slug((string) $this->input('name')), 'active' => $this->boolean('active')]);
    }
}
