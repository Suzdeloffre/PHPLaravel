<x-layout>
    <x-slot:title>Catalogue — Rencontres jeux</x-slot:title>

    <h1>Catalogue des évènements</h1>

    <form method="GET" action="{{ route('events.index') }}" class="card">
        <p>
            <label for="q">Recherche (titre ou jeu)</label><br>
            <input type="text" id="q" name="q" value="{{ request('q') }}" placeholder="Ex. Catan, Donjons…">
        </p>

        <p>
            <label for="game_id">Jeu</label><br>
            <select id="game_id" name="game_id">
                <option value="">Tous les jeux</option>
                @foreach ($games as $game)
                    <option value="{{ $game->id }}" @selected((string) request('game_id') === (string) $game->id)>
                        {{ $game->name }}
                    </option>
                @endforeach
            </select>
        </p>

        <p>
            <label for="type">Type d'évènement</label><br>
            <select id="type" name="type">
                <option value="">Tous les types</option>
                @foreach (\App\Models\Event::TYPES as $typeKey => $typeLabel)
                    <option value="{{ $typeKey }}" @selected(request('type') === $typeKey)>
                        {{ $typeLabel }}
                    </option>
                @endforeach
            </select>
        </p>

        <p>
            <label for="city">Ville</label><br>
            <input type="text" id="city" name="city" value="{{ request('city') }}" placeholder="Ex. Besançon">
        </p>

        <p>
            <label for="date">Date</label><br>
            <input type="date" id="date" name="date" value="{{ request('date') }}">
        </p>

        <p>
            <label>
                <input type="checkbox" name="include_past" value="1" @checked(request()->boolean('include_past'))>
                Inclure les évènements passés
            </label>
        </p>

        <p>
            <button type="submit">Filtrer</button>
            <a href="{{ route('events.index') }}">Réinitialiser</a>
        </p>
    </form>

    @forelse ($events as $event)
        <x-event-card :event="$event" />
    @empty
        <p>Aucun évènement ne correspond à vos critères.</p>
    @endforelse

    <div>
        {{ $events->links() }}
    </div>
</x-layout>
