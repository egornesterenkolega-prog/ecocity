<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferCaptainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'new_captain_id' => ['required', 'integer', 'exists:users,id'],
            'password' => ['required', 'string'],
        ];
    }

    public function attributes(): array
    {
        return ['new_captain_id' => 'Новый капитан', 'password' => 'Пароль'];
    }
}
