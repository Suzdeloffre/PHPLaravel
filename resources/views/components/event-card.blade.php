@props(['event'])

<article {{ $attributes->class(['card', 'is-past' => $event->isPast()]) }}>
    <h3>
        <a href="{{ route('events.show', $event) }}">{{ $event->title }}</a>
        @if ($event->game)
            <small>— {{ $event->game->name }}</small>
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
        · {{ $event->participantsCount() }}/{{ $event->max_players }} joueurs
    </p>
</article>
