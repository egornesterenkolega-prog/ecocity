<!DOCTYPE html>
<html lang="ru">
<head><meta charset="utf-8"><title>Мероприятие отменено</title></head>
<body>
<h1>EcoCity</h1>
<p>Здравствуйте, {{ $userName }}!</p>
<p>Мероприятие «{{ $title }}» отменено. Регистрация вашей команды прекращена.</p>
<p>Причина: {{ $reason }}</p>
<p><a href="{{ $url }}">Страница мероприятия</a></p>
<p>С уважением, команда EcoCity</p>
</body>
</html>
