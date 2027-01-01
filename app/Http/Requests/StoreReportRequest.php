<?php

namespace App\Http\Requests;

use App\Models\AccountReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'account_id' => 'nullable|integer',
            'problem_id' => ['nullable', Rule::in(array_keys(AccountReport::PROBLEMS))],
            'urgency' => ['required', Rule::in([AccountReport::URGENCY_LOW, AccountReport::URGENCY_NORMAL, AccountReport::URGENCY_HIGH])],
            'description' => 'required|string|max:5000',
            'contact' => 'nullable|string|max:255',
            'purchase_source' => 'nullable|string|max:255',
        ];
    }
}
