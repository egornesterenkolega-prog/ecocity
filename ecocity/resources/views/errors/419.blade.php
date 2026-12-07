@extends('layouts.app')
@section('title', 'Страница устарела (419)')
@section('content')
<section class="section">
    <div class="container stack">
        <h1>Страница устарела (419)</h1>
        <p>Время действия формы истекло. Вернитесь назад, обновите страницу и повторите действие.</p>
        <p><a class="btn btn-primary" href="{{ url('/') }}">На главную</a></p>
    </div>
</section>
@endsection
