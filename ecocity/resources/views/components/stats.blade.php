@props(['stats'])
<div class="stats" role="list" aria-label="EcoCity в цифрах">
    <div class="stat" role="listitem"><strong>{{ $stats['users'] }}</strong>волонтёров в сообществе</div>
    <div class="stat" role="listitem"><strong>{{ $stats['teams'] }}</strong>активных команд</div>
    <div class="stat" role="listitem"><strong>{{ $stats['events'] }}</strong>завершённых мероприятий</div>
    <div class="stat" role="listitem"><strong>{{ $stats['volunteers'] }}</strong>участий в мероприятиях</div>
</div>
