<?php

namespace App\Http\Requests;

use App\Support\Dt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Gate 'admin' в контроллере
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ];
    }

    /** Период по умолчанию: 90 дней назад … 90 дней вперёд (даты в Asia/Almaty). */
    public function fromDate(): string
    {
        return $this->filled('from') && ! $this->hasErrors() ? $this->input('from') : Carbon::now(Dt::tz())->subDays(90)->format('Y-m-d');
    }

    public function toDate(): string
    {
        return $this->filled('to') && ! $this->hasErrors() ? $this->input('to') : Carbon::now(Dt::tz())->addDays(90)->format('Y-m-d');
    }

    public function fromUtc(): Carbon
    {
        return Carbon::parse($this->fromDate(), Dt::tz())->startOfDay()->utc();
    }

    public function toUtc(): Carbon
    {
        return Carbon::parse($this->toDate(), Dt::tz())->endOfDay()->utc();
    }

    private function hasErrors(): bool
    {
        return validator($this->only('from', 'to'), $this->rules())->fails();
    }
}
