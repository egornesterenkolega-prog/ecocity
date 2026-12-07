<!DOCTYPE html>
<html lang="ru">
<head><meta charset="utf-8"><title>Ваш доступ к EcoCity</title></head>
<body>
<h1>EcoCity</h1>
<p>Здравствуйте, {{ $name }}!</p>
<p>Ваша заявка волонтёра одобрена. Для вас создана учётная запись.</p>
<p>Адрес входа: <a href="{{ route('login') }}">{{ route('login') }}</a></p>
<p>Электронная почта: <strong>{{ $email }}</strong><br>
Временный пароль: <strong>{{ $password }}</strong></p>
<p>При первом входе система попросит вас сменить временный пароль на собственный.</p>
<p>С уважением, команда EcoCity</p>
</body>
</html>
