@extends('layouts.app')
@section('title', 'Профиль')
@section('content')
<section class="section">
    <div class="container">
        <div class="page-header"><h1>Профиль</h1></div>
        <div class="grid grid-2">
            <div class="card card-body stack">
                <h2>Мои данные</h2>
                <dl class="kv">
                    <dt>Имя</dt><dd>{{ $user->name }}</dd>
                    <dt>Телефон</dt><dd>{{ $user->phone_formatted }}</dd>
                    <dt>Электронная почта</dt><dd>{{ $user->email }}</dd>
                    <dt>Дата регистрации</dt><dd>@dt($user->created_at)</dd>
                    <dt>Команда</dt>
                    <dd>
                        @if($membership && $membership->team)
                            <a href="{{ route('teams.show', $membership->team_id) }}">{{ $membership->team->name }}</a>
                            @if($membership->is_captain)<x-badge class="badge-info">{{ __('accounts.captain') }}</x-badge>@endif
                        @else
                            <span class="muted">Не состоите в команде</span>
                        @endif
                    </dd>
                </dl>
                @if($application)
                    <h3>Предпочтения из заявки волонтёра</h3>
                    <dl class="kv">
                        <dt>Направление</dt><dd>{{ $application->direction?->name }}</dd>
                        <dt>Удобное время</dt><dd>{{ implode(', ', $application->timeSlotLabels()) }}</dd>
                    </dl>
                @endif
                <p><a class="btn btn-secondary" href="{{ route('profile.password') }}">Сменить пароль</a></p>
            </div>

            <form method="post" action="{{ route('profile.update') }}" class="form card card-body" novalidate>
                @csrf
                @method('PUT')
                <h2>Редактирование</h2>
                <x-field name="name" label="Имя и фамилия" :value="old('name', $user->name)" required autocomplete="name" maxlength="100" />
                <x-field name="phone" type="tel" label="Телефон" :value="old('phone', $user->phone_formatted)" required autocomplete="tel" />
                <x-field name="email" type="email" label="Электронная почта" :value="old('email', $user->email)" required autocomplete="email" />
                <div class="actions"><button type="submit" class="btn btn-primary">Сохранить</button></div>
            </form>
        </div>

        <h2>Мои мероприятия</h2>
        <h3>Предстоящие</h3>
        @forelse($upcoming as $event)
            @if($loop->first)<ul class="stack">@endif
            <li><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a> — @dt($event->starts_at), {{ $event->address }}</li>
            @if($loop->last)</ul>@endif
        @empty
            <x-empty>Нет предстоящих мероприятий, на которые вы включены в состав регистрации.</x-empty>
        @endforelse

        <h3>История участия</h3>
        @forelse($history as $row)
            @if($loop->first)<ul class="stack">@endif
            <li>
                <a href="{{ route('events.show', $row->registration->event_id) }}">{{ $row->registration->event->title }}</a> — @dtdate($row->registration->event->starts_at)
                @if($row->attended === true)<x-badge class="badge-success">{{ __('accounts.attended') }}</x-badge>
                @elseif($row->attended === false)<x-badge class="badge-danger">{{ __('accounts.absent') }}</x-badge>
                @else<x-badge class="badge-muted">{{ __('accounts.not_marked') }}</x-badge>@endif
            </li>
            @if($loop->last)</ul>@endif
        @empty
            <x-empty>История участия пока пуста.</x-empty>
        @endforelse
    </div>
</section>
@endsection
