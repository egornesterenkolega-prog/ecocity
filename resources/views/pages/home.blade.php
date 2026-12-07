@extends('layouts.app')
@section('title', 'Главная')
@section('meta_description', 'EcoCity объединяет неравнодушных жителей: уборка парков, скверов, берегов водоёмов и озеленение города. Присоединяйтесь к волонтёрам!')
@section('content')
<section class="hero">
    <div class="container stack">
        <h1>Сделаем наш город чище вместе</h1>
        <p>EcoCity объединяет неравнодушных жителей, которые хотят видеть свой город чистым и зелёным. Присоединяйтесь к уборкам парков, скверов и берегов рек — каждый час вашего времени делает городскую среду лучше.</p>
        <p class="actions">
            <a class="btn btn-secondary" href="{{ $cta['url'] }}">{{ $cta['label'] }}</a>
            <a class="btn" href="{{ route('events.index') }}">Смотреть мероприятия</a>
        </p>
    </div>
</section>

<section class="section">
    <div class="container split">
        <div class="stack">
            <h2>Наша миссия</h2>
            <p>Мы создаём сообщество людей, которым не всё равно, в каком городе они живут. Наша миссия — сделать заботу об окружающей среде ежедневной привычкой каждого жителя и сделать участие в экоинициативах простым и доступным.</p>
            <ol>
                <li>Регулярно очищать парки, скверы, улицы и берега водоёмов от мусора.</li>
                <li>Вовлекать жителей всех возрастов в экологические инициативы.</li>
                <li>Увеличивать количество зелёных зон в городе.</li>
                <li>Формировать культуру раздельного сбора отходов.</li>
            </ol>
        </div>
        <img src="{{ asset('img/about-team.jpg') }}" alt="Команда волонтёров EcoCity" width="1200" height="800" loading="lazy">
    </div>
</section>

<section class="section alt">
    <div class="container">
        <h2>Почему стоит присоединиться</h2>
        <div class="grid grid-3">
            @foreach([
                ['leaf','Реальный результат','После первой же уборки вы увидите, как меняется ваше любимое место в городе.'],
                ['team','Новые друзья','Работайте в команде единомышленников и знакомьтесь с людьми со схожими интересами.'],
                ['calendar','Гибкий график','Выбирайте мероприятия в будни или выходные, утром или вечером.'],
                ['check','Опыт и сертификаты','Получайте сертификат волонтёра и подтверждённые волонтёрские часы.'],
                ['broom','Всё необходимое выдаём','Перчатки, мешки, инвентарь и инструктаж по технике безопасности — на месте.'],
                ['sprout','Забота о будущем','Вы делаете город лучше для себя, близких и будущих поколений.'],
            ] as [$icon, $title, $text])
                <div class="feature">
                    <img class="icon" src="{{ asset('img/icons/'.$icon.'.svg') }}" alt="" width="40" height="40">
                    <div><h3>{{ $title }}</h3><p>{{ $text }}</p></div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2>Ближайшие мероприятия</h2>
        <p class="muted">Выберите мероприятие и примите участие вместе с командой EcoCity.</p>
        @if($events->isEmpty())
            <x-empty>Сейчас нет подходящих мероприятий. Загляните позже — новые акции появляются регулярно.</x-empty>
        @else
            <div class="grid grid-3">
                @foreach($events as $event)
                    <x-event-card :event="$event" />
                @endforeach
            </div>
        @endif
        <p><a href="{{ route('events.index') }}">Все мероприятия</a></p>
    </div>
</section>

<section class="section alt">
    <div class="container">
        <h2>EcoCity в цифрах</h2>
        <x-stats :stats="$stats" />
    </div>
</section>

@guest
<section class="section">
    <div class="container split">
        <img src="{{ asset('img/volunteer.jpg') }}" alt="Волонтёры на уборке" width="1200" height="800" loading="lazy">
        <div class="stack">
            <h2>Готовы изменить свой город к лучшему?</h2>
            <p>Заполните короткую заявку, создайте команду или вступите в существующую — и отправляйтесь на первую уборку уже в эти выходные.</p>
            <p><a class="btn btn-primary" href="{{ route('volunteer.show') }}">Подать заявку</a></p>
        </div>
    </div>
</section>
@endguest
@endsection
