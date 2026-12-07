<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CancelRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $admin = (bool) $this->user()?->isAdmin();

        return [
            'reason' => [Rule::requiredIf($admin), 'nullable', 'string', 'max:500', Rule::when($admin, ['min:10'])],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => __('messages.reason_required'),
            'reason.min' => __('messages.reason_required'),
        ];
    }
}
