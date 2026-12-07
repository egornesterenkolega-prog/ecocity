<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TeamIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'free' => ['nullable', 'boolean'],
            'show_disbanded' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:name,members'],
            'dir' => ['nullable', 'in:asc,desc'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
