@php
    $r = request();
    $teamRouteId = $r->route('team') instanceof \App\Models\Team ? $r->route('team')->id : $r->route('team');
    $myTeamPage = $navTeamId && $r->routeIs('teams.show', 'teams.edit') && (int) $teamRouteId === (int) $navTeamId;
@endphp
<ul class="nav-list">
    <li><a href="{{ route('home') }}" @if($r->routeIs('home')) aria-current="page" @endif>Главная</a></li>
    <li><a href="{{ route('about') }}" @if($r->routeIs('about')) aria-current="page" @endif>О компании</a></li>
    <li><a href="{{ route('events.index') }}" @if($r->routeIs('events.*', 'registrations.*')) aria-current="page" @endif>Мероприятия</a></li>
    @if(! $navUser)
        <li><a href="{{ route('volunteer.show') }}" @if($r->routeIs('volunteer.*')) aria-current="page" @endif>Как стать волонтёром</a></li>
        <li><a href="{{ route('login') }}" @if($r->routeIs('login')) aria-current="page" @endif>Вход</a></li>
        <li><a href="{{ route('register') }}" @if($r->routeIs('register')) aria-current="page" @endif>Регистрация</a></li>
    @elseif($navUser->isAdmin())
        <li><a href="{{ route('teams.index') }}" @if($r->routeIs('teams.*', 'invite.*')) aria-current="page" @endif>Команды</a></li>
        <li><a href="{{ route('users.index') }}" @if($r->routeIs('users.*')) aria-current="page" @endif>Пользователи</a></li>
        <li><a href="{{ route('applications.index') }}" @if($r->routeIs('applications.*')) aria-current="page" @endif>Заявки волонтёров @if($navPending > 0)<span class="nav-badge" aria-label="на рассмотрении: {{ $navPending }}">{{ $navPending }}</span>@endif</a></li>
        <li><a href="{{ route('reports.index') }}" @if($r->routeIs('reports.*')) aria-current="page" @endif>Отчёты</a></li>
        <li><a href="{{ route('audit.index') }}" @if($r->routeIs('audit.*')) aria-current="page" @endif>Журнал</a></li>
        <li><a href="{{ route('notifications.index') }}" @if($r->routeIs('notifications.*')) aria-current="page" @endif>Уведомления @if($navUnread > 0)<span class="nav-badge" aria-label="непрочитанных: {{ $navUnread }}">{{ $navUnread }}</span>@endif</a></li>
        <li><a href="{{ route('profile.show') }}" @if($r->routeIs('profile.*')) aria-current="page" @endif>Профиль</a></li>
        <li><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Выход</button></form></li>
    @else
        <li><a href="{{ route('teams.index') }}" @if(($r->routeIs('teams.*', 'invite.*')) && ! $myTeamPage) aria-current="page" @endif>Команды</a></li>
        @if($navTeamId)
            <li><a href="{{ route('teams.show', $navTeamId) }}" @if($myTeamPage) aria-current="page" @endif>Моя команда</a></li>
        @endif
        <li><a href="{{ route('notifications.index') }}" @if($r->routeIs('notifications.*')) aria-current="page" @endif>Уведомления @if($navUnread > 0)<span class="nav-badge" aria-label="непрочитанных: {{ $navUnread }}">{{ $navUnread }}</span>@endif</a></li>
        <li><a href="{{ route('profile.show') }}" @if($r->routeIs('profile.*')) aria-current="page" @endif>Профиль</a></li>
        <li><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Выход</button></form></li>
    @endif
</ul>
