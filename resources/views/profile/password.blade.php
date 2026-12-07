@extends('layouts.app')
@section('title', 'Смена пароля')
@section('content')
<section class="section">
    <div class="container container-narrow">
        <div class="page-header"><h1>Смена пароля</h1></div>
        @if($mustChange)
            <p class="alert alert-warning" role="status">{{ __('accounts.must_change_password') }}</p>
        @endif
        <form method="post" action="{{ route('profile.password.update') }}" class="form card card-body" novalidate>
            @csrf
            @method('PUT')
            <x-field name="current_password" type="password" label="Текущий пароль" required autocomplete="current-password" />
            <x-field name="password" type="password" label="Новый пароль" required autocomplete="new-password" hint="Не менее 8 символов, минимум одна буква и одна цифра" />
            <x-field name="password_confirmation" type="password" label="Подтверждение нового пароля" required autocomplete="new-password" />
            <div class="actions">
                <button type="submit" class="btn btn-primary">Сменить пароль</button>
                @unless($mustChange)<a href="{{ route('profile.show') }}">Назад в профиль</a>@endunless
            </div>
        </form>
    </div>
</section>
@endsection
