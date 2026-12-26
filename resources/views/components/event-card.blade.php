@props(['event'])

<article {{ $attributes->class(['card', 'is-past' => $event->isPast()]) }}>
    <h3>
        <a href="{{ route('events.show', $event) }}">{{ $event->title }}</a>
        @if ($event->gameName())
            <small>— {{ $event->gameName() }}</small>
        @endif
    </h3>
    <x-event-badges :event="$event" />
    <p>
        @if ($event->startsAt())
            {{ $event->startsAt()->translatedFormat('l j F Y à H\hi') }}
        @endif
        @if ($event->city)
            · {{ $event->city }}
        @endif
        @if ($event->isConvention())
            · {{ \App\Models\Event::TYPES[$event->type] }}
        @else
            · {{ $event->participantsCount() }}/{{ $event->max_players }} joueurs
        @endif
    </p>
</article>
