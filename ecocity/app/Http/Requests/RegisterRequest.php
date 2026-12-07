<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ContactFieldsRules;
use App\Support\Rules;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    use ContactFieldsRules;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeContactInput();
    }

    public function rules(): array
    {
        return $this->contactRules() + [
            'password' => ['required', 'string', 'confirmed', Rules::password()],
        ];
    }

    public function messages(): array
    {
        return $this->contactMessages();
    }
}
