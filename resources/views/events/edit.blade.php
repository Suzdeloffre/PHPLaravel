<x-layout>
    <x-slot:title>Modifier {{ $event->title }} — Rencontres jeux</x-slot:title>

    <h1>Modifier l'évènement</h1>

    @error('session')
        <div class="flash flash-error">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('events.update', $event) }}" class="card">
        @csrf
        @method('PATCH')

        @if ($event->isInSeries())
            <fieldset>
                <legend>Portée de la modification (série)</legend>
                <p>
                    <label>
                        <input type="radio" name="scope" value="{{ \App\Models\Event::SCOPE_ONE }}" @checked(old('scope', \App\Models\Event::SCOPE_ONE) === \App\Models\Event::SCOPE_ONE)>
                        Cette date seulement
                    </label>
                </p>
                <p>
                    <label>
                        <input type="radio" name="scope" value="{{ \App\Models\Event::SCOPE_SERIES }}" @checked(old('scope') === \App\Models\Event::SCOPE_SERIES)>
                        Toutes les dates à venir de la série ({{ $upcomingSeriesCount }} dates)
                    </label>
                </p>
                <p>
                    <small>En modifiant toute la série, les modifications faites date par date sur les champs communs seront remplacées.</small>
                </p>
                <x-form-error field="scope" />

                <p>
                    <label for="shift_days">Décaler toutes les dates à venir de N jours (optionnel, entre -30 et +30, uniquement si « Toutes les dates »)</label><br>
                    <input type="number" id="shift_days" name="shift_days" min="-30" max="30" value="{{ old('shift_days') }}" placeholder="Ex. 1 ou -1">
                    <small>Les dates existantes sont décalées de N jours sans recalculer la règle de fréquence.</small>
                    <x-form-error field="shift_days" />
                </p>
            </fieldset>
        @endif

        @include('events._form', ['event' => $event, 'games' => $games])

        <p>
            <button type="submit">Enregistrer les modifications</button>
            <a href="{{ route('events.show', $event) }}">Retour à l'évènement</a>
        </p>
    </form>

    @if ($event->type === \App\Models\Event::TYPE_CAMPAIGN)
        <section class="card" id="sessions">
            <h2>Séances de la campagne</h2>

            @foreach ($event->sessions as $session)
                <div style="border-top: 1px solid #eee; padding: .75rem 0;">
                    @if ($session->starts_at->lt(now()))
                        <p>
                            {{ $session->starts_at->translatedFormat('l j F Y à H\hi') }}
                            @if ($session->ends_at)
                                — {{ $session->ends_at->translatedFormat('H\hi') }}
                            @endif
                            <span class="badge badge-muted">Passée (non modifiable)</span>
                        </p>
                    @else
                        <form method="POST" action="{{ route('sessions.update', $session) }}" style="display: inline-block;">
                            @csrf
                            @method('PATCH')
                            <label>
                                Début :
                                <input type="datetime-local" name="starts_at" value="{{ $session->starts_at->format('Y-m-d\TH:i') }}" required>
                            </label>
                            <label>
                                Fin :
                                <input type="datetime-local" name="ends_at" value="{{ $session->ends_at?->format('Y-m-d\TH:i') }}">
                            </label>
                            <button type="submit">Mettre à jour</button>
                        </form>
                    @endif

                    @if ($event->sessions->count() > 1)
                        <form method="POST" action="{{ route('sessions.destroy', $session) }}" style="display: inline-block; margin-left: .5rem;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" onclick="return confirm('Supprimer cette séance ?')">Supprimer</button>
                        </form>
                    @endif
                </div>
            @endforeach

            <h3>Ajouter une séance</h3>
            <form method="POST" action="{{ route('sessions.store', $event) }}">
                @csrf
                <p>
                    <label for="new_starts_at">Début</label><br>
                    <input type="datetime-local" id="new_starts_at" name="starts_at" required>
                </p>
                <p>
                    <label for="new_ends_at">Fin (facultatif)</label><br>
                    <input type="datetime-local" id="new_ends_at" name="ends_at">
                </p>
                <p><button type="submit">Ajouter la séance</button></p>
            </form>
        </section>
    @endif
</x-layout>
