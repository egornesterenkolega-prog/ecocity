@extends('layouts.app')
@section('title', 'Регистрация')
@section('meta_description', 'Создайте учётную запись EcoCity, чтобы создавать команды и участвовать в экологических мероприятиях.')
@section('content')
<section class="section">
    <div class="container container-narrow">
        <div class="page-header"><h1>Регистрация</h1></div>
        <form method="post" action="{{ route('register.store') }}" class="form card card-body" novalidate>
            @csrf
            <x-field name="name" label="Имя и фамилия" :value="old('name')" required autocomplete="name" maxlength="100" />
            <x-field name="phone" type="tel" label="Телефон" :value="old('phone')" required autocomplete="tel" hint="Например: +7 (701) 123-45-67 или 87011234567" />
            <x-field name="email" type="email" label="Электронная почта" :value="old('email')" required autocomplete="email" />
            <x-field name="password" type="password" label="Пароль" required autocomplete="new-password" hint="Не менее 8 символов, минимум одна буква и одна цифра" />
            <x-field name="password_confirmation" type="password" label="Подтверждение пароля" required autocomplete="new-password" />
            <div class="actions">
                <button type="submit" class="btn btn-primary">Зарегистрироваться</button>
                <a href="{{ route('login') }}">Уже есть аккаунт? Войти</a>
            </div>
        </form>
    </div>
</section>
@endsection
