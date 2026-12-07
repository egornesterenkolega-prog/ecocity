<?php

namespace App\Http\Requests;

use App\Models\Team;
use App\Support\Text;
use Illuminate\Foundation\Http\FormRequest;

/** Создание и редактирование команды. Права проверяются Policy в контроллере. */
class TeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge(['name' => Text::collapse($this->input('name'))]);
        }
    }

    public function rules(): array
    {
        $ignore = $this->route('team');
        $ignoreId = $ignore instanceof Team ? $ignore->id : null;

        return [
            'name' => [
                'required', 'string', 'min:3', 'max:50',
                // уникальность среди нерасформированных команд, без учёта регистра (collation *_ci), после схлопывания пробелов
                function (string $attr, mixed $value, \Closure $fail) use ($ignoreId) {
                    $exists = Team::query()->active()
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower((string) $value)])
                        ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
                        ->exists();
                    if ($exists) {
                        $fail(__('messages.team_name_taken'));
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'Название команды', 'description' => 'Описание'];
    }
}
