@extends('layouts.app')
@section('title', $team->name)
@section('meta_description', \App\Support\Text::metaDescription($team->description ?: 'Команда волонтёров EcoCity «'.$team->name.'»'))
@section('content')
<section class="section container stack">
    <div class="page-header">
        <h1>{{ $team->name }}
            @if($team->isDisbanded()) <x-badge class="badge-muted">Расформирована</x-badge> @endif
        </h1>
        <div class="btn-group">
            @if($isCaptain)
                <a class="btn btn-secondary" href="{{ route('teams.edit', $team) }}">Редактировать</a>
            @endif
            @if($isMember)
                <form method="post" action="{{ route('teams.leave', $team) }}"
                      data-confirm="{{ ($isCaptain && $members->count() === 1) ? 'Вы единственный участник: команда будет расформирована. Продолжить?' : 'Покинуть команду?' }}">
                    @csrf
                    <button class="btn btn-danger" type="submit">{{ ($isCaptain && $members->count() === 1) ? 'Покинуть и расформировать' : 'Покинуть команду' }}</button>
                </form>
            @endif
        </div>
    </div>

    <div class="card card-body stack">
        @if($team->description)<div class="multiline">{{ $team->description }}</div>@endif
        <dl class="kv">
            <dt>Капитан</dt><dd>{{ $captain?->user?->name ?? '—' }}</dd>
            <dt>Участников</dt><dd>{{ $members->count() }} из {{ $max }}</dd>
            <dt>Создана</dt><dd>@dt($team->created_at)</dd>
            @if($team->isDisbanded())<dt>Расформирована</dt><dd>@dt($team->disbanded_at)</dd>@endif
        </dl>

        @if(! $isAdmin && ! $isMember && ! $team->isDisbanded())
            @if($myRequest)
                <p class="alert">Ваша заявка отправлена @dt($myRequest->created_at) и ожидает рассмотрения.</p>
                <form method="post" action="{{ route('join-requests.destroy', $myRequest) }}" data-confirm="Отозвать заявку?">
                    @csrf @method('DELETE')
                    <button class="btn btn-secondary" type="submit">Отозвать заявку</button>
                </form>
            @elseif($cooldownUntil)
                <p class="alert">{{ __('messages.reapply_cooldown', ['team' => $team->name, 'datetime' => \App\Support\Dt::format($cooldownUntil)]) }}</p>
            @elseif($canApply)
                <form method="post" action="{{ route('teams.requests.store', $team) }}">
                    @csrf
                    <button class="btn btn-primary" type="submit">Подать заявку</button>
                </form>
            @elseif(! $isAdmin)
                <p class="muted">Чтобы подать заявку, сначала покиньте текущую команду.</p>
            @endif
        @endif
    </div>

    <div class="card card-body">
        <h2>Участники</h2>
        <div class="table-wrap">
            <table class="table table-cards">
                <thead><tr><th>Имя</th><th>Роль</th><th>Дата вступления</th>@if($isCaptain)<th>Действия</th>@endif</tr></thead>
                <tbody>
                @foreach($members as $m)
                    <tr>
                        <td data-label="Имя">{{ $m->user->name }}</td>
                        <td data-label="Роль">{{ $m->is_captain ? 'Капитан' : 'Участник' }}</td>
                        <td data-label="Дата вступления">@dt($m->joined_at)</td>
                        @if($isCaptain)
                        <td data-label="Действия">
                            @unless($m->is_captain)
                            <form method="post" action="{{ route('teams.members.destroy', [$team, $m->user_id]) }}" data-confirm="Исключить участника из команды?">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm" type="submit">Исключить</button>
                            </form>
                            @endunless
                        </td>
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card card-body">
        <h2>Регистрации на мероприятия</h2>
        @if($registrations->isEmpty())
            <x-empty>У команды нет регистраций на мероприятия.</x-empty>
        @else
            <div class="table-wrap">
                <table class="table table-cards">
                    <thead><tr><th>Мероприятие</th><th>Дата</th><th>Статус</th><th>Участников</th></tr></thead>
                    <tbody>
                    @foreach($registrations as $r)
                        <tr>
                            <td data-label="Мероприятие"><a href="{{ route('events.show', $r->event_id) }}">{{ $r->event->title }}</a></td>
                            <td data-label="Дата">@dt($r->event->starts_at)</td>
                            <td data-label="Статус"><x-badge :class="$r->status->badgeClass()">{{ $r->status->label() }}</x-badge></td>
                            <td data-label="Участников">{{ $r->members_count }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if($isCaptain)
        @include('teams.partials.captain-panel')
    @endif

    @if($isAdmin)
        <div class="card card-body">
            <h2>История членства</h2>
            <div class="table-wrap">
                <table class="table table-cards">
                    <thead><tr><th>Пользователь</th><th>Вступил</th><th>Вышел</th><th>Причина</th></tr></thead>
                    <tbody>
                    @foreach($history as $h)
                        <tr>
                            <td data-label="Пользователь">{{ $h->user->name }}@if($h->is_captain) (капитан)@endif</td>
                            <td data-label="Вступил">@dt($h->joined_at)</td>
                            <td data-label="Вышел">{{ $h->left_at ? \App\Support\Dt::format($h->left_at) : '—' }}</td>
                            <td data-label="Причина">{{ $h->leave_reason?->label() ?? '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</section>
@endsection
