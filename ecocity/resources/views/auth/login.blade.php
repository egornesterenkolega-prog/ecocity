@extends('layouts.app')
@section('title', 'Вход')
@section('meta_description', 'Войдите в личный кабинет EcoCity.')
@section('content')
<section class="section">
    <div class="container container-narrow">
        <div class="page-header"><h1>Вход</h1></div>
        <form method="post" action="{{ route('login.store') }}" class="form card card-body" novalidate>
            @csrf
            <x-field name="email" type="email" label="Электронная почта" :value="old('email')" required autocomplete="email" />
            <x-field name="password" type="password" label="Пароль" required autocomplete="current-password" />
            <x-checkbox name="remember" label="Запомнить меня" :checked="old('remember')" />
            <div class="actions">
                <button type="submit" class="btn btn-primary">Войти</button>
                <a href="{{ route('register') }}">Нет аккаунта? Зарегистрироваться</a>
            </div>
        </form>
    </div>
</section>
@endsection
