<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Ошибка') — EcoCity</title>
    <meta name="description" content="@yield('meta_description', 'Страница ошибки EcoCity')">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/ecocity.css">
</head>
<body>
<main id="main" class="section">
    <div class="container stack">
        @yield('content')
    </div>
</main>
</body>
</html>
