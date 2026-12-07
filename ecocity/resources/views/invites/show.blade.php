@extends('layouts.app')
@section('title', 'Приглашение в команду «'.$team->name.'»')
@section('content')
<section class="section container">
    <div class="card card-body stack">
        <h1>Приглашение в команду «{{ $team->name }}»</h1>
        @if($team->description)<div class="multiline">{{ $team->description }}</div>@endif
        <dl class="kv">
            <dt>Капитан</dt><dd>{{ $captain?->user?->name ?? '—' }}</dd>
            <dt>Участников</dt><dd>{{ $count }}</dd>
        </dl>

        @guest
            <p>Чтобы вступить в команду, войдите или зарегистрируйтесь. После этого вы вернётесь на эту страницу.</p>
            <div class="btn-group">
                <a class="btn btn-primary" href="{{ route('login') }}">Войти</a>
                <a class="btn btn-secondary" href="{{ route('register') }}">Зарегистрироваться</a>
            </div>
        @else
            @if(auth()->user()->isAdmin())
                <p class="alert">Администратор не может состоять в командах.</p>
            @else
                <form method="post" action="{{ route('invite.join', $token) }}">
                    @csrf
                    <button class="btn btn-primary" type="submit">Подтвердить вступление</button>
                </form>
            @endif
        @endguest
    </div>
</section>
@endsection
