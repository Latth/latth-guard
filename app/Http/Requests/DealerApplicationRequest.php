<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DealerApplicationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ref_code' => 'required|string|max:12',
            'store_name' => 'required|string|max:100',
            'admin_email' => 'required|email|max:255',
            'message' => 'nullable|string|max:500',
        ];
    }
}
