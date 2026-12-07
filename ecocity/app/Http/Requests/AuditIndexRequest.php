<?php

namespace App\Http\Requests;

use App\Support\Dt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class AuditIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // доступ проверяется Gate 'admin' в контроллере
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'string', 'regex:/^(system|\d+)$/'],
            'subject_type' => ['nullable', 'string', Rule::in(array_keys(__('audit.subjects')))],
            'action' => ['nullable', 'string', Rule::in(array_keys(__('audit.actions')))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ];
    }

    public function fromUtc(): ?Carbon
    {
        return $this->filled('from') ? Carbon::parse($this->input('from'), Dt::tz())->startOfDay()->utc() : null;
    }

    public function toUtc(): ?Carbon
    {
        return $this->filled('to') ? Carbon::parse($this->input('to'), Dt::tz())->endOfDay()->utc() : null;
    }
}
