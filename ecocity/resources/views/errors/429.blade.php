@extends('layouts.app')
@section('title', 'Слишком много запросов (429)')
@section('content')
<section class="section">
    <div class="container stack">
        <h1>Слишком много запросов (429)</h1>
        <p>Вы превысили допустимую частоту запросов. Подождите немного и попробуйте снова.</p>
        <p><a class="btn btn-primary" href="{{ url('/') }}">На главную</a></p>
    </div>
</section>
@endsection
