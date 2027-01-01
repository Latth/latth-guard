<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BindGameRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'code' => 'required|string',
            'account_id' => 'required|integer',
        ];
    }
}
