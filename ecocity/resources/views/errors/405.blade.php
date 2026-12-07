@extends('layouts.app')
@section('title', 'Метод не поддерживается (405)')
@section('content')
<section class="section">
    <div class="container stack">
        <h1>Метод не поддерживается (405)</h1>
        <p>Эта страница не поддерживает такой способ обращения.</p>
        <p><a class="btn btn-primary" href="{{ url('/') }}">На главную</a></p>
    </div>
</section>
@endsection
