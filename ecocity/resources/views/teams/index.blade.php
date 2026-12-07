@extends('layouts.app')
@section('title', 'Команды')
@section('meta_description', 'Список команд волонтёров EcoCity')
@section('content')
<section class="section container">
    <div class="page-header">
        <h1>Команды</h1>
        @can('create', App\Models\Team::class)
            <a class="btn btn-primary" href="{{ route('teams.create') }}">Создать команду</a>
        @endcan
    </div>

    <form method="get" action="{{ route('teams.index') }}" class="filters">
        <div class="form-field">
            <label for="f-q">Поиск по названию</label>
            <input id="f-q" type="search" name="q" value="{{ request('q') }}" maxlength="100">
        </div>
        <div class="form-field">
            <label for="f-sort">Сортировка</label>
            <select id="f-sort" name="sort">
                <option value="name" @selected(request('sort', 'name') === 'name')>По названию</option>
                <option value="members" @selected(request('sort') === 'members')>По количеству участников</option>
            </select>
        </div>
        <div class="form-field">
            <label for="f-dir">Порядок</label>
            <select id="f-dir" name="dir">
                <option value="asc" @selected(request('dir', 'asc') === 'asc')>По возрастанию</option>
                <option value="desc" @selected(request('dir') === 'desc')>По убыванию</option>
            </select>
        </div>
        <label class="choice"><input type="checkbox" name="free" value="1" @checked(request()->boolean('free'))> Есть свободные места</label>
        @if(auth()->user()->isAdmin())
            <label class="choice"><input type="checkbox" name="show_disbanded" value="1" @checked(request()->boolean('show_disbanded'))> Показывать расформированные</label>
        @endif
        <button class="btn btn-secondary" type="submit">Применить</button>
    </form>

    @if($teams->isEmpty())
        <x-empty>Команды не найдены.</x-empty>
    @else
        <div class="table-wrap">
            <table class="table table-cards">
                <thead><tr><th>Название</th><th>Капитан</th><th>Участники</th><th>Мероприятия</th></tr></thead>
                <tbody>
                @foreach($teams as $team)
                    <tr>
                        <td data-label="Название">
                            <a href="{{ route('teams.show', $team) }}">{{ $team->name }}</a>
                            @if($team->isDisbanded()) <x-badge class="badge-muted">Расформирована</x-badge> @endif
                        </td>
                        <td data-label="Капитан">{{ $team->captainMembership?->user?->name ?? '—' }}</td>
                        <td data-label="Участники">{{ $team->members_count }} из {{ $max }}</td>
                        <td data-label="Мероприятия">{{ $team->events_count }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $teams->links() }}
    @endif
</section>
@endsection
