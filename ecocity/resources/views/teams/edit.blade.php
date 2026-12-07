@extends('layouts.app')
@section('title', 'Редактирование команды')
@section('content')
<section class="section container">
    <div class="page-header"><h1>Редактирование команды</h1></div>
    <form method="post" action="{{ route('teams.update', $team) }}" class="form card card-body">
        @csrf
        @method('PUT')
        @include('teams.partials.form-fields', ['team' => $team])
        <div class="actions">
            <button class="btn btn-primary" type="submit">Сохранить</button>
            <a class="btn btn-secondary" href="{{ route('teams.show', $team) }}">Отмена</a>
        </div>
    </form>
</section>
@endsection
