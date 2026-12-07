@extends('layouts.app')
@section('title', 'Экологические мероприятия')
@section('meta_description', 'Экологические мероприятия EcoCity: уборка парков, скверов, берегов водоёмов, городских улиц и озеленение. Выберите мероприятие и зарегистрируйте команду.')
@if($canonical)
    @section('canonical', $canonical)
@endif
@section('content')
<section class="section container">
    <div class="page-header">
        <h1>Экологические мероприятия</h1>
        @can('create', App\Models\Event::class)
            <a class="btn btn-primary" href="{{ route('events.create') }}">Создать мероприятие</a>
        @endcan
    </div>
    <p>Мы регулярно проводим уборки и акции по озеленению в разных районах города. Выберите мероприятие и узнайте подробности.</p>

    <form method="get" action="{{ route('events.index') }}" class="filters">
        <div class="form-field">
            <label for="f-q">Поиск по названию и адресу</label>
            <input id="f-q" type="search" name="q" value="{{ request('q') }}" maxlength="100">
        </div>
        <x-select name="direction" label="Направление" :options="$directions" :value="request('direction')" placeholder="Все направления" />
        <x-select name="status" label="Статус" :options="$statuses" :value="request('status')" placeholder="Любой статус" />
        <x-field name="from" label="Дата с" type="date" :value="request('from')" />
        <x-field name="to" label="Дата по" type="date" :value="request('to')" />
        <div class="form-field">
            <label for="f-sort">Сортировка</label>
            <select id="f-sort" name="sort">
                <option value="date" @selected(request('sort', 'date') === 'date')>По дате проведения</option>
                <option value="free" @selected(request('sort') === 'free')>По количеству свободных мест</option>
            </select>
        </div>
        <div class="form-field">
            <label for="f-dir">Порядок</label>
            <select id="f-dir" name="dir">
                <option value="" @selected(! request('dir'))>По умолчанию</option>
                <option value="asc" @selected(request('dir') === 'asc')>По возрастанию</option>
                <option value="desc" @selected(request('dir') === 'desc')>По убыванию</option>
            </select>
        </div>
        <label class="choice"><input type="checkbox" name="free" value="1" @checked(request()->boolean('free'))> Только со свободными местами</label>
        <div class="actions">
            <button class="btn btn-primary" type="submit">Применить</button>
            <a class="btn btn-secondary" href="{{ route('events.index') }}">Сбросить</a>
        </div>
    </form>

    @if($events->isEmpty())
        <x-empty>Мероприятий по заданным условиям не найдено.</x-empty>
    @else
        <div class="grid grid-3">
            @foreach($events as $event)
                <x-event-card :event="$event" :teamRegistration="$teamRegs[$event->id] ?? null" />
            @endforeach
        </div>
        {{ $events->links() }}
    @endif
</section>
@endsection
