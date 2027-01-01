<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckCodeRequest extends FormRequest
{
    public function rules(): array
    {
        return ['code' => 'required|string'];
    }

    // Kopyalarken gelen boşluklar anahtarı geçersiz kılmasın
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => trim($this->input('code'))]);
        }
    }
}
