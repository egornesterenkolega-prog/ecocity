@props(['event', 'teamRegistration' => null])
@php
    $excerpt = \App\Support\Text::metaDescription($event->description, 200);
@endphp
<article class="card">
    <img class="card-media" src="{{ $event->imageUrl(true) }}" alt="{{ $event->title }}" width="400" height="225" loading="lazy">
    <div class="card-body">
        <p class="muted">{{ $event->direction->name }}</p>
        <h3><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a></h3>
        <p><x-badge :class="$event->status->badgeClass()">{{ $event->status->label() }}</x-badge></p>
        <p>{{ $excerpt }}</p>
        <ul class="meta-list">
            <li><strong>Дата:</strong> @dt($event->starts_at)</li>
            <li><strong>Место:</strong> {{ $event->address }}</li>
            <li><strong>Места:</strong> занято {{ $event->occupiedSeats() }}, свободно {{ $event->freeSeats() }}</li>
            @if($teamRegistration)
                <li><strong>Ваша команда:</strong> {{ $teamRegistration->status->label() }}</li>
            @endif
        </ul>
        <p><a class="btn btn-sm" href="{{ route('events.show', $event) }}">Подробнее<span class="sr-only"> о мероприятии «{{ $event->title }}»</span></a></p>
    </div>
</article>
