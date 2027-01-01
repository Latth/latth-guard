<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateKeysRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'quantity' => 'required|integer|min:1|max:1000',
            'account_id' => 'nullable|integer',
            'max_accounts' => 'nullable|integer|min:1|max:10',
            'duration_days' => 'nullable|integer|min:1|max:36500',
            'refresh_get_time' => 'nullable|integer|min:0|max:8760',
            'max_codes' => 'nullable|integer|min:1|max:10000',
            'prefix' => 'nullable|string|max:20|regex:/^[A-Za-z0-9_-]+$/',
        ];
    }
}
