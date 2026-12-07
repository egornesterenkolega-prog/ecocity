@extends('layouts.app')
@section('title', 'Пользователи')
@section('content')
<section class="section">
    <div class="container">
        <div class="page-header">
            <h1>Пользователи</h1>
            <a class="btn btn-secondary" href="{{ route('users.export', request()->query()) }}">Экспорт в CSV</a>
        </div>

        @error('reason')<p class="alert alert-error" role="alert">{{ $message }}</p>@enderror

        <form method="get" action="{{ route('users.index') }}" class="filters">
            <x-field name="q" label="Поиск (имя, email, телефон)" :value="$filters['q'] ?? ''" maxlength="100" />
            <x-select name="team" label="Команда" placeholder="Все" :options="['yes' => 'В команде', 'no' => 'Без команды']" :value="$filters['team'] ?? ''" />
            <x-select name="status" label="Статус" placeholder="Все" :options="['active' => 'Активен', 'blocked' => 'Заблокирован']" :value="$filters['status'] ?? ''" />
            <x-select name="sort" label="Сортировка" :options="['date_desc' => 'Дата регистрации ↓', 'date_asc' => 'Дата регистрации ↑', 'name_asc' => 'Имя А–Я', 'name_desc' => 'Имя Я–А']" :value="$filters['sort'] ?? 'date_desc'" />
            <div class="actions"><button type="submit" class="btn btn-primary">Применить</button> <a href="{{ route('users.index') }}">Сбросить</a></div>
        </form>

        @if($users->isEmpty())
            <x-empty>Пользователи не найдены.</x-empty>
        @else
        <div class="table-wrap">
            <table class="table table-cards">
                <thead><tr><th>Имя</th><th>Телефон</th><th>Email</th><th>Команда</th><th>Статус</th><th>Регистрация</th><th>Действия</th></tr></thead>
                <tbody>
                @foreach($users as $u)
                    <tr>
                        <td data-label="Имя">{{ $u->name }}</td>
                        <td data-label="Телефон">{{ $u->phone_formatted }}</td>
                        <td data-label="Email">{{ $u->email }}</td>
                        <td data-label="Команда">
                            @if($u->activeMembership?->team)
                                {{ $u->activeMembership->team->name }}
                                @if($u->activeMembership->is_captain)<x-badge class="badge-info">{{ __('accounts.captain') }}</x-badge>@endif
                            @else <span class="muted">—</span> @endif
                        </td>
                        <td data-label="Статус">
                            @if($u->is_blocked)
                                <x-badge class="badge-danger">{{ __('accounts.status_blocked') }}</x-badge>
                                @if($u->blocked_reason)<div class="muted">{{ $u->blocked_reason }}</div>@endif
                            @else
                                <x-badge class="badge-success">{{ __('accounts.status_active') }}</x-badge>
                            @endif
                        </td>
                        <td data-label="Регистрация">@dt($u->created_at)</td>
                        <td data-label="Действия">
                            @if($u->isAdmin())
                                <span class="muted">Администратор</span>
                            @elseif($u->is_blocked)
                                <form method="post" action="{{ route('users.unblock', $u) }}" data-confirm="Разблокировать пользователя?">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-secondary">Разблокировать</button>
                                </form>
                            @else
                                <details>
                                    <summary class="btn btn-sm btn-danger">Заблокировать</summary>
                                    <form method="post" action="{{ route('users.block', $u) }}" class="form">
                                        @csrf
                                        <div class="form-field">
                                            <label for="reason-{{ $u->id }}">Причина блокировки *</label>
                                            <input id="reason-{{ $u->id }}" type="text" name="reason" required maxlength="500">
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-danger">Подтвердить</button>
                                    </form>
                                </details>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
        @endif
    </div>
</section>
@endsection
