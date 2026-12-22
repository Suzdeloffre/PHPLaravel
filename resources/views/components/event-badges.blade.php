@props(['event'])

<span class="badges">
    @if ($event->isCancelled())
        <span class="badge badge-danger">Annulé</span>
    @endif
    @if ($event->isPast())
        <span class="badge badge-muted">Passé</span>
    @endif
    @if ($event->isFull())
        <span class="badge badge-warning">Complet</span>
    @elseif (! $event->isCancelled() && ! $event->isPast() && ! $event->registrationsOpen())
        <span class="badge badge-muted">Inscriptions closes</span>
    @endif
    @if ($event->isBelowMinimum())
        <span class="badge badge-warning">Minimum non atteint ({{ $event->participantsCount() }}/{{ $event->min_players }})</span>
    @endif
</span>
