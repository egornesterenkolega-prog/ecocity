@extends('layouts.app')
@section('title', 'Создание команды')
@section('content')
<section class="section container">
    <div class="page-header"><h1>Создание команды</h1></div>
    <form method="post" action="{{ route('teams.store') }}" class="form card card-body">
        @csrf
        @include('teams.partials.form-fields', ['team' => null])
        <div class="actions">
            <button class="btn btn-primary" type="submit">Создать</button>
            <a class="btn btn-secondary" href="{{ route('teams.index') }}">Отмена</a>
        </div>
    </form>
</section>
@endsection
