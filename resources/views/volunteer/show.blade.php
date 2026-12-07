@extends('layouts.app')
@section('title', 'Как стать волонтёром')
@section('meta_description', 'Как стать волонтёром EcoCity: пять простых шагов и форма предварительной заявки.')
@section('content')
<header class="page-header"><div class="container"><h1>Как стать волонтёром</h1>
<p>Вступить в сообщество EcoCity просто — достаточно пяти шагов.</p></div></header>

<section class="section">
    <div class="container stack">
        <h2>Инструкция для волонтёров</h2>
        <ol class="steps">
            <li><strong>Познакомьтесь с EcoCity</strong> — узнайте о наших направлениях и принципах.</li>
            <li><strong>Подайте предварительную заявку</strong> — заполните форму на этой странице (или сразу зарегистрируйтесь на платформе).</li>
            <li><strong>Создайте команду или присоединитесь к существующей</strong> — с друзьями, коллегами или однокурсниками.</li>
            <li><strong>Выберите подходящее мероприятие</strong> — в удобное время и в удобном районе.</li>
            <li><strong>Примите участие в составе команды</strong> — инвентарь и инструктаж обеспечим мы.</li>
        </ol>
    </div>
</section>

<section class="section alt">
    <div class="container">
        @auth
            <h2>Вы уже участник сообщества</h2>
            <p>Заявка не нужна — перейдите к командам и мероприятиям.</p>
            <p><a class="btn btn-primary" href="{{ route('teams.index') }}">Перейти к командам</a></p>
        @else
            <h2>Предварительная регистрация волонтёра</h2>
            <p class="form-hint">Поля, отмеченные звёздочкой (*), обязательны для заполнения.</p>
            <form class="form" method="POST" action="{{ route('volunteer.store') }}" novalidate>
                @csrf
                <div class="hp-field" aria-hidden="true">
                    <label for="website">Не заполняйте это поле</label>
                    <input id="website" type="text" name="website" value="" tabindex="-1" autocomplete="off">
                </div>

                <x-field name="name" label="Имя и фамилия" :value="old('name')" required autocomplete="name" hint="Например: Айгерим Садыкова" maxlength="100" />

                <div class="form-field">
                    <x-field name="email" label="Электронная почта" type="email" :value="old('email')" required autocomplete="email" hint="name@example.com" maxlength="191" />
                    @if($errors->has('email_login'))
                        <p><a href="{{ route('login') }}">Перейти на страницу входа</a></p>
                    @endif
                </div>

                <x-field name="phone" label="Номер телефона" type="tel" :value="old('phone')" required autocomplete="tel" hint="+7 (700) 000-00-00" />

                <fieldset class="fieldset" @if($errors->has('format')) aria-describedby="format-error" @endif>
                    <legend>Формат участия <span aria-hidden="true">*</span></legend>
                    @foreach($formats as $f)
                        <label class="choice">
                            <input type="radio" name="format" value="{{ $f->value }}" @checked(old('format') === $f->value) required>
                            <span>{{ $f->label() }}</span>
                        </label>
                    @endforeach
                    @error('format')<span class="form-error" id="format-error">{{ $message }}</span>@enderror
                </fieldset>

                <x-field name="team_name" label="Название команды" :value="old('team_name')" maxlength="50" hint="Заполните, если участвуете в составе команды" />

                <x-select name="direction_id" label="Предпочтительное направление" :options="$directions" :value="old('direction_id')" placeholder="Выберите направление" required />

                <fieldset class="fieldset" @if($errors->has('time_slots')) aria-describedby="time_slots-error" @endif>
                    <legend>Удобное время для участия <span aria-hidden="true">*</span></legend>
                    @foreach($slots as $slot)
                        <label class="choice">
                            <input type="checkbox" name="time_slots[]" value="{{ $slot->value }}" @checked(in_array($slot->value, (array) old('time_slots', []), true))>
                            <span>{{ $slot->label() }}</span>
                        </label>
                    @endforeach
                    @error('time_slots')<span class="form-error" id="time_slots-error">{{ $message }}</span>@enderror
                    @error('time_slots.*')<span class="form-error">{{ $message }}</span>@enderror
                </fieldset>

                <x-field name="comment" label="Комментарий" type="textarea" :value="old('comment')" maxlength="1000" hint="Не более 1000 символов" />

                <x-checkbox name="consent" label="Я согласен(на) на обработку персональных данных" :checked="(bool) old('consent')" required />

                <p><button class="btn btn-primary" type="submit">Зарегистрироваться</button></p>
                <p class="form-hint">Это предварительная заявка. После рассмотрения координатор EcoCity свяжется с вами по электронной почте.</p>
            </form>
        @endauth
    </div>
</section>
@endsection
