<?php

namespace App\Http\Requests;

use App\Support\Dt;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/** Создание и редактирование мероприятия (правила раздела 7.1). Даты вводятся в Asia/Almaty. */
class EventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // права проверяет контроллер через EventPolicy
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'direction_id' => ['required', 'integer', 'exists:directions,id'],
            'description' => ['required', 'string', 'min:50', 'max:10000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date'],
            'address' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:'.(int) config('ecocity.min_team_size'), 'max:'.(int) config('ecocity.max_event_capacity')],
            'registration_starts_at' => ['required', 'date'],
            'registration_ends_at' => ['required', 'date'],
            'image' => [
                'nullable', 'file', 'max:2048',
                // тип проверяется по СОДЕРЖИМОМУ файла, а не по расширению
                'mimetypes:image/jpeg,image/png,image/webp',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }
                    $info = @getimagesize($value->getRealPath());
                    if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                        $fail(__('events.validation.image_type'));

                        return;
                    }
                    if ($info[0] < 800 || $info[1] < 450) {
                        $fail(__('events.validation.image_size'));
                    }
                },
            ],
            'remove_image' => ['nullable', 'boolean'],
            'version' => [$this->isMethod('PUT') ? 'required' : 'nullable', 'integer', 'min:1'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $p = $this->parsed();
            if ($p['ends_at']->lte($p['starts_at'])) {
                $validator->errors()->add('ends_at', __('events.validation.ends_after_start'));
            } elseif ($p['starts_at']->diffInMinutes($p['ends_at']) > (int) config('ecocity.max_event_duration_hours') * 60) {
                $validator->errors()->add('ends_at', __('events.validation.duration', ['hours' => config('ecocity.max_event_duration_hours')]));
            }
            if ($p['registration_ends_at']->lt($p['registration_starts_at'])) {
                $validator->errors()->add('registration_ends_at', __('events.validation.reg_end_after_start'));
            } elseif ($p['registration_ends_at']->gt($p['starts_at'])) {
                $validator->errors()->add('registration_ends_at', __('events.validation.reg_end_before_event'));
            }
        }];
    }

    /** @return array<string,CarbonInterface> даты в UTC */
    private function parsed(): array
    {
        $out = [];
        foreach (['starts_at', 'ends_at', 'registration_starts_at', 'registration_ends_at'] as $k) {
            $out[$k] = Dt::parseInput($this->input($k));
        }

        return $out;
    }

    /** Данные для сервиса: даты в UTC. @return array<string,mixed> */
    public function payload(): array
    {
        $data = $this->safe()->only(['title', 'direction_id', 'description', 'address']);
        $data['capacity'] = (int) $this->input('capacity');
        $data['direction_id'] = (int) $data['direction_id'];

        return array_merge($data, $this->parsed());
    }
}
