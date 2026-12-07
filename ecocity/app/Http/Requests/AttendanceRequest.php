<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'attended' => ['nullable', 'array'],
            'attended.*' => ['integer'],
        ];
    }

    /** @return list<int> id участников снимка, отмеченных как присутствовавшие */
    public function attendedIds(): array
    {
        return array_map('intval', $this->validated('attended') ?? []);
    }
}
