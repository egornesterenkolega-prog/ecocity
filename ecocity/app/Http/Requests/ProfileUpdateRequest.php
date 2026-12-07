<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ContactFieldsRules;
use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    use ContactFieldsRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeContactInput();
    }

    public function rules(): array
    {
        // уникальность проверяется без учёта собственной записи
        return $this->contactRules(true, true, $this->user()->id);
    }

    public function messages(): array
    {
        return $this->contactMessages();
    }
}
