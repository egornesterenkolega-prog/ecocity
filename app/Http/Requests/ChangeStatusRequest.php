<?php

namespace App\Http\Requests;

use App\Enums\EventStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'to' => ['required', Rule::in(array_column(EventStatus::cases(), 'value'))],
            // причина обязательна для «Отменено» — минимум 10 символов (проверяется и в сервисе)
            'comment' => [
                Rule::requiredIf(fn () => $this->input('to') === EventStatus::Cancelled->value),
                'nullable', 'string', 'max:1000',
                Rule::when($this->input('to') === EventStatus::Cancelled->value, ['min:10']),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'comment.required' => __('messages.cancel_reason_required'),
            'comment.min' => __('messages.cancel_reason_required'),
        ];
    }
}
