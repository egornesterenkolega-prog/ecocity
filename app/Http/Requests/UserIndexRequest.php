<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/** Фильтры и сортировка списка пользователей (и CSV-экспорта). */
class UserIndexRequest extends FormRequest
{
    public const SORTS = ['name_asc', 'name_desc', 'date_asc', 'date_desc'];

    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', User::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'team' => ['nullable', 'in:yes,no'],
            'status' => ['nullable', 'in:active,blocked'],
            'sort' => ['nullable', 'in:'.implode(',', self::SORTS)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
