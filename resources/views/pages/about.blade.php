@extends('layouts.app')
@section('title', 'О компании')
@section('meta_description', 'EcoCity — компания, которая организует экологические мероприятия по уборке городских территорий, парков, скверов и берегов водоёмов.')
@section('content')
<header class="page-header"><div class="container"><h1>О компании EcoCity</h1>
<p>Чистый город · зелёное будущее</p></div></header>

<section class="section">
    <div class="container split">
        <div class="stack">
            <p>EcoCity — компания, которая организует экологические мероприятия по уборке городских территорий, парков, скверов и берегов рек и озёр. Мы привлекаем волонтёров, запускаем экоинициативы и помогаем волонтёрам объединяться в команды.</p>
            <p>Мы работаем вместе с городскими службами, школами, университетами и бизнесом. Каждое мероприятие готовим заранее: согласуем территорию, обеспечиваем участников инвентарём и организуем вывоз собранных отходов.</p>
        </div>
        <img src="{{ asset('img/about-team.jpg') }}" alt="Команда волонтёров EcoCity" width="1200" height="800" loading="lazy">
    </div>
</section>

<section class="section alt">
    <div class="container">
        <h2>Миссия и принципы</h2>
        <p><strong>Миссия:</strong> сделать заботу о городской среде привычкой каждого жителя.</p>
        <ol>
            <li><strong>Открытость</strong> — участвовать может любой человек от 14 лет.</li>
            <li><strong>Безопасность</strong> — каждое мероприятие начинается с инструктажа, все участники получают средства защиты.</li>
            <li><strong>Ответственность</strong> — собранные отходы мы сортируем и отправляем на переработку.</li>
            <li><strong>Командность</strong> — вместе мы достигаем больше, чем поодиночке.</li>
            <li><strong>Уважение к природе</strong> — мы бережём растения, животных и водоёмы.</li>
        </ol>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2>Направления деятельности</h2>
        <div class="grid grid-2">
            @foreach($directions as $d)
                <article class="card"><div class="card-body">
                    <h3>{{ $d->name }}</h3>
                    <p>{{ $d->description }}</p>
                    <p class="muted">Мероприятий: {{ $d->published_events_count }}</p>
                    <p><a href="{{ route('events.index', ['direction' => $d->id]) }}">Смотреть мероприятия направления «{{ $d->name }}»</a></p>
                </div></article>
            @endforeach
        </div>
    </div>
</section>

<section class="section alt">
    <div class="container split">
        <div class="stack">
            <h2>Почему важно волонтёрство</h2>
            <p>Волонтёры — сердце EcoCity. Городские службы не всегда могут поддерживать чистоту на каждой территории, и участие жителей помогает быстро решать проблемы загрязнения. Кроме того, человек, однажды собравший мусор в парке, уже никогда не бросит его там сам — так волонтёрство меняет отношение людей к своему городу.</p>
        </div>
        <img src="{{ asset('img/volunteer.jpg') }}" alt="Волонтёры за работой" width="1200" height="800" loading="lazy">
    </div>
</section>

<section class="section">
    <div class="container">
        <h2>Наши результаты</h2>
        <x-stats :stats="$stats" />
    </div>
</section>
@endsection
