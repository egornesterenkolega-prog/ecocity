@extends('layouts.app')
@section('title', 'Новое мероприятие')
@section('content')
<section class="section container">
    <div class="page-header"><h1>Новое мероприятие</h1></div>
    <form class="form" method="post" action="{{ route('events.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('events._form')
        <div class="actions">
            <button class="btn btn-primary" type="submit">Создать</button>
            <a class="btn btn-secondary" href="{{ route('events.index') }}">Отмена</a>
        </div>
    </form>
</section>
@endsection
