@php
    $pageTitle = trim($__env->yieldContent('title')) ?: 'EcoCity';
    $fullTitle = $pageTitle === 'EcoCity' ? 'EcoCity — чистый город начинается с вас' : $pageTitle.' — EcoCity';
    $metaDescription = trim($__env->yieldContent('meta_description')) ?: 'EcoCity — волонтёрские экологические мероприятия: уборка парков, скверов, берегов водоёмов и озеленение города.';
    $ogImage = trim($__env->yieldContent('og_image')) ?: asset('img/hero.jpg');
    $canonical = trim($__env->yieldContent('canonical'));
    if ($canonical === '') {
        $q = request()->query();
        if ((int) ($q['page'] ?? 1) <= 1) { unset($q['page']); }
        $canonical = url()->current().($q ? '?'.http_build_query($q) : '');
    }
@endphp
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:url" content="{{ $canonical }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/ecocity.css') }}">
    @stack('head')
</head>
<body>
<a class="skip-link" href="#main">Перейти к содержимому</a>
<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="{{ route('home') }}" aria-label="EcoCity — на главную"><img src="{{ asset('img/logo/ecocity-logo.svg') }}" alt="EcoCity" width="160" height="40"></a>
        <nav class="nav-desktop" aria-label="Основная навигация">
            @include('layouts.nav')
        </nav>
        <details class="nav-toggle">
            <summary>Меню</summary>
            <nav aria-label="Мобильная навигация">
                @include('layouts.nav')
            </nav>
        </details>
    </div>
</header>

<div class="container"><x-flash /></div>
<main id="main">
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <h2>Контакты</h2>
                <ul>
                    <li>ул. Кенесары, 40, офис 12, Астана</li>
                    <li><a href="tel:+77172551234">+7 (7172) 55-12-34</a></li>
                    <li><a href="mailto:info@ecocity.kz">info@ecocity.kz</a></li>
                    <li>Пн–Пт, 09:00–18:00</li>
                </ul>
            </div>
            <div>
                <h2>Разделы</h2>
                <ul>
                    <li><a href="{{ route('home') }}">Главная</a></li>
                    <li><a href="{{ route('about') }}">О компании</a></li>
                    <li><a href="{{ route('events.index') }}">Мероприятия</a></li>
                    <li><a href="{{ route('volunteer.show') }}">Как стать волонтёром</a></li>
                </ul>
            </div>
            <div>
                <h2>Мы в соцсетях</h2>
                <ul>
                    <li><a href="#">Instagram</a></li>
                    <li><a href="#">Telegram</a></li>
                    <li><a href="#">YouTube</a></li>
                </ul>
            </div>
        </div>
        <p class="copyright">© {{ date('Y') }} EcoCity. Все права защищены.</p>
    </div>
</footer>
<script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
