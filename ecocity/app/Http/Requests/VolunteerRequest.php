<?php

namespace App\Http\Requests;

use App\Enums\ParticipationFormat;
use App\Enums\TimeSlot;
use App\Enums\VolunteerApplicationStatus;
use App\Http\Requests\Concerns\ContactFieldsRules;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Support\Text;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

/** Форма предварительной заявки волонтёра (/volunteer). Общие правила имени/email/телефона — в трейте. */
class VolunteerRequest extends FormRequest
{
    use ContactFieldsRules;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeContactInput();
        if ($this->has('team_name')) {
            $this->merge(['team_name' => Text::collapse($this->input('team_name'))]);
        }
    }

    /** Скрытое поле-ловушка для ботов. */
    public function honeypotTripped(): bool
    {
        return trim((string) $this->input('website', '')) !== '';
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return $this->contactRules(uniqueEmail: false, uniquePhone: false) + [
            'format' => ['required', Rule::enum(ParticipationFormat::class)],
            'team_name' => ['nullable', 'required_if:format,'.ParticipationFormat::Team->value, 'string', 'max:50'],
            'direction_id' => ['required', 'integer', Rule::exists('directions', 'id')],
            'time_slots' => ['required', 'array', 'min:1'],
            'time_slots.*' => ['string', Rule::in(array_column(TimeSlot::cases(), 'value'))],
            'comment' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
        ];
    }

    /** @return array<string,string> */
    public function messages(): array
    {
        return $this->contactMessages() + [
            'time_slots.required' => 'Выберите хотя бы один вариант удобного времени.',
            'time_slots.min' => 'Выберите хотя бы один вариант удобного времени.',
            'team_name.required_if' => 'Укажите название команды.',
            'consent.accepted' => 'Необходимо согласие на обработку персональных данных.',
            'format.required' => 'Выберите формат участия.',
            'direction_id.required' => 'Выберите предпочтительное направление.',
        ];
    }

    /** @return array<int,\Closure> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->has('email')) {
                return;
            }
            $email = (string) $this->input('email');
            if (User::query()->where('email', $email)->exists()) {
                $validator->errors()->add('email', __('messages.volunteer_already_member', ['login_link' => '']));
                $validator->errors()->add('email_login', '1'); // подсказка шаблону: показать ссылку на вход
            } elseif (VolunteerApplication::query()->where('email', $email)
                ->where('status', VolunteerApplicationStatus::Pending->value)->exists()) {
                $validator->errors()->add('email', __('messages.volunteer_pending'));
            }
        }];
    }

    protected function failedValidation(Validator $validator): void
    {
        // Бот: делаем вид, что заявка принята
        if ($this->honeypotTripped()) {
            throw new HttpResponseException(
                redirect()->route('volunteer.thanks')->with('volunteer_application_id', (int) VolunteerApplication::query()->max('id') + 1)
            );
        }
        parent::failedValidation($validator);
    }

    /** @return array<string,mixed> данные для VolunteerApplicationService::submit() */
    public function applicationData(): array
    {
        $d = $this->validated();
        $d['team_name'] = ($d['format'] === ParticipationFormat::Team->value) ? $d['team_name'] : null;
        $d['time_slots'] = array_values($d['time_slots']);
        $d['consent'] = true;

        return $d;
    }
}
