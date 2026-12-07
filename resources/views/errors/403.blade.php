@extends('layouts.app')
@section('title', 'Доступ запрещён (403)')
@section('content')
<section class="section">
    <div class="container stack">
        <h1>Доступ запрещён (403)</h1>
        <p>У вас нет прав для этого действия или просмотра этой страницы.</p>
        <p><a class="btn btn-primary" href="{{ url('/') }}">На главную</a></p>
    </div>
</section>
@endsection
