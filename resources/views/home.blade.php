<x-layout>
    <x-slot:title>Accueil — Rencontres jeux</x-slot:title>

    <h1>Rencontres jeux</h1>
    <p>Trouvez une partie près de chez vous ou proposez la vôtre.</p>
    <p><a href="{{ route('events.index') }}">Voir le catalogue</a></p>

    <h2>Prochains évènements</h2>
    @forelse ($events as $event)
        <x-event-card :event="$event" />
    @empty
        <p>Aucun évènement à venir pour le moment.</p>
    @endforelse
</x-layout>
