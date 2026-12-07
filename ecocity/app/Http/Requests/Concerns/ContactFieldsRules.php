<?php

namespace App\Http\Requests\Concerns;

use App\Support\Phone;
use App\Support\Text;
use Illuminate\Validation\Rule;

/**
 * Общие правила полей «имя / email / телефон» для /register, /volunteer и редактирования профиля.
 * Правила не дублируются: все Form Request подключают этот трейт.
 */
trait ContactFieldsRules
{
    /** Нормализует вход ДО валидации (вызывать из prepareForValidation). */
    protected function normalizeContactInput(): void
    {
        $merge = [];
        if ($this->has('name')) {
            $merge['name'] = Text::collapse($this->input('name'));
        }
        if ($this->has('email')) {
            $merge['email'] = mb_strtolower(trim((string) $this->input('email')));
        }
        if ($this->has('phone')) {
            // если номер не распознан — оставляем как есть, правило regex его отклонит
            $merge['phone'] = Phone::normalize($this->input('phone')) ?? trim((string) $this->input('phone'));
        }
        $this->merge($merge);
    }

    /**
     * @param  bool  $uniqueEmail  проверять уникальность email среди пользователей
     * @param  bool  $uniquePhone  проверять уникальность телефона среди пользователей
     * @param  int|null  $ignoreUserId  собственная запись (редактирование профиля)
     * @return array<string,array<int,mixed>>
     */
    protected function contactRules(bool $uniqueEmail = true, bool $uniquePhone = true, ?int $ignoreUserId = null): array
    {
        $email = ['required', 'string', 'email:rfc', 'max:191'];
        if ($uniqueEmail) {
            $email[] = Rule::unique('users', 'email')->ignore($ignoreUserId);
        }
        $phone = ['required', 'string', 'regex:/^\+7\d{10}$/'];
        if ($uniquePhone) {
            $phone[] = Rule::unique('users', 'phone')->ignore($ignoreUserId);
        }

        return [
            'name' => [
                'required', 'string', 'min:2', 'max:100',
                // только буквы, пробел и дефис
                'regex:/^[\p{L}][\p{L}\- ]*$/u',
                // минимум два слова
                fn (string $attr, mixed $value, \Closure $fail) => count(preg_split('/\s+/u', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY)) >= 2
                    ? null : $fail(__('validation.custom.name.two_words')),
            ],
            'email' => $email,
            'phone' => $phone,
        ];
    }

    /** @return array<string,string> */
    protected function contactMessages(): array
    {
        return [
            'email.unique' => __('messages.email_taken'),
            'phone.unique' => __('validation.custom.phone.unique'),
            'phone.regex' => __('validation.custom.phone.format'),
            'name.regex' => __('validation.custom.name.regex'),
        ];
    }
}
