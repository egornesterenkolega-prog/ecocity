@extends('layouts.app')
@section('title', 'Редактирование: '.$event->title)
@section('content')
<section class="section container">
    <div class="page-header"><h1>Редактирование мероприятия</h1></div>
    <p>Статус: <x-badge :class="$event->status->badgeClass()">{{ $event->status->label() }}</x-badge>. Статус меняется на странице мероприятия.</p>
    <form class="form" method="post" action="{{ route('events.update', $event) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        <input type="hidden" name="version" value="{{ $event->version }}">
        @include('events._form')
        <div class="actions">
            <button class="btn btn-primary" type="submit">Сохранить</button>
            <a class="btn btn-secondary" href="{{ route('events.show', $event) }}">Отмена</a>
        </div>
    </form>
    @can('delete', $event)
        <form method="post" action="{{ route('events.destroy', $event) }}" data-confirm="Удалить черновик мероприятия?">
            @csrf
            @method('DELETE')
            <button class="btn btn-danger" type="submit">Удалить мероприятие</button>
        </form>
    @endcan
</section>
@endsection
