@extends('layouts.app')
@section('title', 'Страница не найдена (404)')
@section('content')
<section class="section">
    <div class="container stack">
        <h1>Страница не найдена (404)</h1>
        <p>{{ $message ?? 'Такой страницы не существует или она была удалена.' }}</p>
        <p><a class="btn btn-primary" href="{{ url('/') }}">На главную</a></p>
    </div>
</section>
@endsection
