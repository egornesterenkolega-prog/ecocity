@extends('layouts.app')
@section('title', $event->title)
@section('meta_description', $event->metaDescription())
@section('og_image', $event->imageUrl())
@section('content')
@php
    $isAdmin = auth()->user()?->isAdmin();
    $now = now();
    $notStarted = $event->status === \App\Enums\EventStatus::RegistrationOpen && $now->lt($event->registration_starts_at);
    $regActive = $event->isRegistrationActive();
@endphp
<article class="section container">
    <div class="page-header">
        <h1>{{ $event->title }}</h1>
        @can('update', $event)
            <a class="btn btn-secondary" href="{{ route('events.edit', $event) }}">Редактировать</a>
        @endcan
    </div>

    <img class="card-media" src="{{ $event->imageUrl() }}" alt="{{ $event->title }}" width="1200" height="675">

    <dl class="kv">
        <dt>Направление</dt><dd>{{ $event->direction->name }}</dd>
        <dt>Статус</dt><dd><x-badge :class="$event->status->badgeClass()">{{ $event->status->label() }}</x-badge></dd>
        <dt>Дата и время</dt><dd>@dt($event->starts_at) — @dt($event->ends_at)</dd>
        <dt>Продолжительность</dt><dd>{{ intdiv($event->starts_at->diffInMinutes($event->ends_at), 60) }} ч {{ $event->starts_at->diffInMinutes($event->ends_at) % 60 }} мин</dd>
        <dt>Место</dt><dd>{{ $event->address }}</dd>
        <dt>Период регистрации</dt><dd>@dt($event->registration_starts_at) — @dt($event->registration_ends_at)</dd>
        <dt>Места</dt><dd>занято {{ $event->occupiedSeats() }} из {{ $event->capacity }}, свободно {{ $event->freeSeats() }}</dd>
        <dt>Лист ожидания</dt><dd>{{ $event->waitlist_count ?? 0 }} команд(ы)</dd>
    </dl>

    @if($event->status === \App\Enums\EventStatus::Cancelled)
        <p class="alert alert-warning" role="status"><strong>Мероприятие отменено.</strong> Причина: {{ $event->cancel_reason }}</p>
    @endif

    <h2>Описание</h2>
    <div class="multiline">{{ $event->description }}</div>

    <h2>Команды с подтверждённой регистрацией</h2>
    @if($confirmed->isEmpty())
        <x-empty>Пока нет подтверждённых регистраций.</x-empty>
    @else
        <ul>
            @foreach($confirmed as $reg)
                <li>{{ $reg->team->name }} — {{ $reg->members_count }} чел.</li>
            @endforeach
        </ul>
    @endif

    <h2>Участие</h2>
    @guest
        <p>Чтобы зарегистрировать команду, <a href="{{ route('login') }}">войдите</a> или <a href="{{ route('register') }}">зарегистрируйтесь</a>.</p>
    @else
        @if($notStarted)
            <p class="alert alert-warning">Регистрация начнётся @dt($event->registration_starts_at)</p>
        @endif
        @if(! $isAdmin)
            @if($team && $isCaptain)
                @if($myReg)
                    <p>Ваша команда «{{ $team->name }}»:
                        <x-badge :class="$myReg->status->badgeClass()">{{ $myReg->status->label() }}</x-badge>
                        @if($waitPosition) — позиция в листе ожидания: {{ $waitPosition }} @endif
                    </p>
                    @if($event->status === \App\Enums\EventStatus::RegistrationOpen)
                        <form method="post" action="{{ route('registrations.destroy', $myReg) }}" data-confirm="{{ $myReg->status === \App\Enums\RegistrationStatus::Waitlist ? 'Выйти из листа ожидания?' : 'Отменить регистрацию команды?' }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-danger" type="submit">{{ $myReg->status === \App\Enums\RegistrationStatus::Waitlist ? 'Выйти из листа ожидания' : 'Отменить регистрацию' }}</button>
                        </form>
                    @else
                        <p class="muted">Регистрация закрыта: отменить участие может только администратор.</p>
                    @endif
                @elseif($regActive)
                    <p>В команде «{{ $team->name }}» {{ $teamSize }} чел.; свободно мест: {{ $event->freeSeats() }}.</p>
                    <div class="btn-group">
                        <form method="post" action="{{ route('events.registrations.store', $event) }}">
                            @csrf
                            <button class="btn btn-primary" type="submit">Зарегистрировать команду</button>
                        </form>
                        @if($teamSize > $event->freeSeats())
                            <form method="post" action="{{ route('events.waitlist.store', $event) }}">
                                @csrf
                                <button class="btn btn-secondary" type="submit">Встать в лист ожидания</button>
                            </form>
                        @endif
                    </div>
                    <p class="form-hint">Если мест на всю команду недостаточно, регистрация не подтверждается — можно встать в лист ожидания.</p>
                @elseif(! $notStarted)
                    <p class="muted">Приём регистраций недоступен.</p>
                @endif
            @elseif($team)
                @if($myReg)
                    <p>Ваша команда «{{ $team->name }}» зарегистрирована: {{ $myReg->status->label() }}.
                        @if($myReg->status === \App\Enums\RegistrationStatus::Confirmed)
                            {{ $inSnapshot ? 'Вы включены в состав регистрации.' : 'Вы не входите в состав регистрации.' }}
                        @endif
                    </p>
                @else
                    <p class="muted">Ваша команда не зарегистрирована на это мероприятие. Регистрирует команду капитан.</p>
                @endif
            @else
                <p class="muted">Участие в мероприятиях возможно только в составе команды. <a href="{{ route('teams.index') }}">Найти команду</a>.</p>
            @endif
        @endif
    @endguest

    @if($isAdmin)
        <h2>Управление статусом</h2>
        @if(empty($transitions))
            <p class="muted">Для текущего статуса переходов нет.</p>
        @else
            <form class="form" method="post" action="{{ route('events.status', $event) }}">
                @csrf
                <div class="form-field">
                    <label for="f-to">Новый статус</label>
                    <select id="f-to" name="to" required>
                        @foreach($transitions as $t)
                            <option value="{{ $t->value }}" @selected(old('to') === $t->value)>{{ $t->label() }}</option>
                        @endforeach
                    </select>
                    @error('to')<span class="form-error">{{ $message }}</span>@enderror
                </div>
                <x-field name="comment" label="Комментарий (для отмены — причина, не менее 10 символов)" type="textarea" rows="3" :value="old('comment')" />
                <button class="btn btn-primary" type="submit">Изменить статус</button>
            </form>
        @endif

        <h2>Регистрации</h2>
        @if($registrations->isEmpty())
            <x-empty>Регистраций нет.</x-empty>
        @else
            <div class="table-wrap">
                <table class="table table-cards">
                    <thead><tr><th>Команда</th><th>Статус</th><th>Человек</th><th>Состав</th><th>Действие</th></tr></thead>
                    <tbody>
                    @foreach($registrations as $reg)
                        <tr>
                            <td data-label="Команда"><a href="{{ route('teams.show', $reg->team_id) }}">{{ $reg->team->name }}</a></td>
                            <td data-label="Статус"><x-badge :class="$reg->status->badgeClass()">{{ $reg->status->label() }}</x-badge>
                                @if($reg->cancel_reason)<br><span class="muted">{{ $reg->cancel_reason }}</span>@endif</td>
                            <td data-label="Человек">{{ $reg->members_count }}</td>
                            <td data-label="Состав">{{ $reg->members->map(fn ($m) => $m->user->name)->implode(', ') ?: '—' }}</td>
                            <td data-label="Действие">
                                @if($reg->status->isActive() && ! $event->status->isFinal())
                                    <form method="post" action="{{ route('registrations.destroy', $reg) }}" data-confirm="Исключить команду из мероприятия?">
                                        @csrf
                                        @method('DELETE')
                                        <label for="reason-{{ $reg->id }}">Причина (не менее 10 символов)</label>
                                        <input id="reason-{{ $reg->id }}" type="text" name="reason" required minlength="10" maxlength="500">
                                        <button class="btn btn-danger btn-sm" type="submit">Исключить</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h2>История статусов</h2>
        <div class="table-wrap">
            <table class="table table-cards">
                <thead><tr><th>Когда</th><th>Кто</th><th>Из</th><th>В</th><th>Комментарий</th></tr></thead>
                <tbody>
                @forelse($history as $h)
                    <tr>
                        <td data-label="Когда">@dt($h->created_at)</td>
                        <td data-label="Кто">{{ $h->author?->name ?? 'Система' }}</td>
                        <td data-label="Из">{{ $h->from_status?->label() ?? '—' }}</td>
                        <td data-label="В">{{ $h->to_status->label() }}</td>
                        <td data-label="Комментарий">{{ $h->comment }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">История пуста.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if($event->status === \App\Enums\EventStatus::Completed)
            <h2>Присутствие</h2>
            @if(! $attendanceEditable)
                <p class="alert alert-warning">Отметки можно изменять в течение {{ config('ecocity.attendance_edit_days') }} дней после окончания мероприятия — сейчас доступен только просмотр.</p>
            @endif
            <form class="form" method="post" action="{{ route('events.attendance', $event) }}">
                @csrf
                @foreach($registrations->where('status', \App\Enums\RegistrationStatus::Confirmed) as $reg)
                    <fieldset class="fieldset">
                        <legend>{{ $reg->team->name }}</legend>
                        @foreach($reg->members as $m)
                            <label class="choice">
                                <input type="checkbox" name="attended[]" value="{{ $m->id }}" @checked($m->attended) @disabled(! $attendanceEditable)>
                                {{ $m->user->name }}
                                @if($m->attended === null)<span class="muted">(не отмечено)</span>@endif
                            </label>
                        @endforeach
                    </fieldset>
                @endforeach
                @if($attendanceEditable)
                    <button class="btn btn-primary" type="submit">Сохранить отметки</button>
                @endif
            </form>
        @endif
    @endif
</article>
@endsection
