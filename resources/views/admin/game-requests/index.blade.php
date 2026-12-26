<x-layout>
    <x-slot:title>Demandes d'ajout de jeux — Administration</x-slot:title>

    <h1>Demandes d'ajout de jeux en attente</h1>

    @forelse ($requests as $gameRequest)
        <article class="card">
            <h2>{{ $gameRequest->name }}</h2>
            <p>
                Demandé par <strong>{{ $gameRequest->user->name }}</strong>
                le {{ $gameRequest->created_at->translatedFormat('j F Y à H\hi') }}
                · Utilisé par <strong>{{ $gameRequest->events_count }}</strong> évènement(s).
            </p>

            @if ($gameRequest->similar_games->isNotEmpty())
                <p>
                    <strong>Jeux proches déjà dans la liste :</strong>
                    {{ $gameRequest->similar_games->pluck('name')->join(', ') }}
                </p>
            @endif

            <form method="POST" action="{{ route('admin.game-requests.approve', $gameRequest) }}" style="margin-bottom: .75rem;">
                @csrf
                @method('PATCH')

                <p>
                    <label for="name-{{ $gameRequest->id }}">Nom à ajouter (modifiable pour corriger l'orthographe)</label><br>
                    <input type="text" id="name-{{ $gameRequest->id }}" name="name" value="{{ $gameRequest->name }}" maxlength="100">
                </p>

                <p>
                    <label for="existing-{{ $gameRequest->id }}">Ou rattacher à un jeu existant (en cas de doublon)</label><br>
                    <select id="existing-{{ $gameRequest->id }}" name="existing_game_id">
                        <option value="">— Créer / utiliser le nom ci-dessus —</option>
                        @foreach ($existingGames as $existingGame)
                            <option value="{{ $existingGame->id }}">{{ $existingGame->name }}</option>
                        @endforeach
                    </select>
                </p>

                <button type="submit">Valider et rattacher les évènements</button>
            </form>

            <form method="POST" action="{{ route('admin.game-requests.reject', $gameRequest) }}">
                @csrf
                @method('PATCH')
                <button type="submit" onclick="return confirm('Refuser cette demande ?')">Refuser</button>
            </form>
        </article>
    @empty
        <p>Aucune demande d'ajout de jeu en attente.</p>
    @endforelse
</x-layout>
