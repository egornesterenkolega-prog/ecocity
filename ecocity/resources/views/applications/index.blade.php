@extends('layouts.app')
@section('title', 'Заявки волонтёров')
@section('content')
<section class="section">
    <div class="container">
        <div class="page-header"><h1>Заявки волонтёров</h1></div>

        @error('reason')<p class="alert alert-error" role="alert">{{ $message }}</p>@enderror

        <form method="get" action="{{ route('applications.index') }}" class="filters">
            <x-select name="status" label="Статус" :options="collect(\App\Enums\VolunteerApplicationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" :value="$status" />
            <x-field name="q" label="Поиск (имя, email)" :value="$q" maxlength="100" />
            <div class="actions"><button type="submit" class="btn btn-primary">Применить</button></div>
        </form>

        @forelse($applications as $a)
            <article class="card card-body stack">
                <h2>Заявка №{{ $a->id }} — {{ $a->name }}
                    <x-badge :class="$a->status->badgeClass()">{{ $a->status->label() }}</x-badge></h2>
                <dl class="kv">
                    <dt>Email</dt><dd>{{ $a->email }}</dd>
                    <dt>Телефон</dt><dd>{{ \App\Support\Phone::format($a->phone) }}</dd>
                    <dt>Формат участия</dt><dd>{{ $a->format->label() }}@if($a->team_name) — «{{ $a->team_name }}»@endif</dd>
                    <dt>Направление</dt><dd>{{ $a->direction?->name }}</dd>
                    <dt>Удобное время</dt><dd>{{ implode(', ', $a->timeSlotLabels()) }}</dd>
                    <dt>Комментарий</dt><dd><div class="multiline">{{ $a->comment }}</div></dd>
                    <dt>Подана</dt><dd>@dt($a->created_at)</dd>
                    @if($a->decided_at)
                        <dt>Рассмотрена</dt><dd>@dt($a->decided_at) @if($a->decider)({{ $a->decider->name }})@endif</dd>
                    @endif
                    @if($a->reject_reason)<dt>Причина отказа</dt><dd><div class="multiline">{{ $a->reject_reason }}</div></dd>@endif
                </dl>
                @if($a->status === \App\Enums\VolunteerApplicationStatus::Pending)
                    <div class="btn-group">
                        <form method="post" action="{{ route('applications.approve', $a) }}" data-confirm="Одобрить заявку и создать учётную запись?">
                            @csrf
                            <button type="submit" class="btn btn-primary">Одобрить</button>
                        </form>
                        <details>
                            <summary class="btn btn-danger">Отклонить</summary>
                            <form method="post" action="{{ route('applications.reject', $a) }}" class="form">
                                @csrf
                                <div class="form-field">
                                    <label for="reject-{{ $a->id }}">Причина отклонения (не менее 10 символов) *</label>
                                    <textarea id="reject-{{ $a->id }}" name="reason" rows="3" required minlength="10" maxlength="500"></textarea>
                                </div>
                                <button type="submit" class="btn btn-danger">Отклонить заявку</button>
                            </form>
                        </details>
                    </div>
                @endif
            </article>
        @empty
            <x-empty>Заявок с таким статусом нет.</x-empty>
        @endforelse
        {{ $applications->links() }}
    </div>
</section>
@endsection
