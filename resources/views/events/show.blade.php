<x-layout>
    <x-slot:title>{{ $event->title }} — Rencontres jeux</x-slot:title>

    @if ($event->isCancelled())
        <div class="flash flash-error">
            <strong>Cet évènement a été annulé.</strong>
        </div>
    @endif

    @if ($event->isBelowMinimum())
        <div class="flash flash-warning">
            <strong>Minimum de joueurs non atteint</strong> :
            {{ $event->participantsCount() }}/{{ $event->min_players }} inscrits.
            @can('manage-event', $event)
                Vous pouvez maintenir l'évènement ou l'annuler ci-dessous.
            @endcan
        </div>
    @endif

    <article @class(['card', 'is-past' => $event->isPast()])>
        <h1>{{ $event->title }}</h1>

        <p>
            <span class="badge">{{ \App\Models\Event::TYPES[$event->type] ?? $event->type }}</span>
            <x-event-badges :event="$event" />
        </p>

        <p>
            @if ($event->gameName())
                <strong>Jeu :</strong> {{ $event->gameName() }}<br>
            @endif
            <strong>Organisé par :</strong> {{ $event->host->name }}<br>
            <strong>Ville :</strong> {{ $event->city }}<br>
            @if (! $event->isConvention())
                <strong>Joueurs :</strong> {{ $event->participantsCount() }}/{{ $event->max_players }}
                @if ($event->min_players)
                    (minimum : {{ $event->min_players }})
                @endif
                <br>
                <strong>Acceptation :</strong>
                {{ $event->acceptance_mode === \App\Models\Event::MODE_MANUAL ? 'Validation par l\'hôte' : 'Automatique (premier arrivé, premier servi)' }}
            @endif
        </p>

        <h2>Description</h2>
        <p>{!! nl2br(e($event->description)) !!}</p>

        <h2>{{ $event->sessions->count() > 1 ? 'Séances' : 'Date' }}</h2>
        <ul>
            @foreach ($event->sessions as $session)
                <li>
                    {{ $session->starts_at->translatedFormat('l j F Y à H\hi') }}
                    @if ($session->ends_at)
                        — {{ $session->ends_at->translatedFormat('l j F Y à H\hi') }}
                    @endif
                    @if ($session->updated_at && $session->created_at && $session->updated_at->gt($session->created_at))
                        <small>(Date modifiée le {{ $session->updated_at->translatedFormat('j F Y') }})</small>
                    @endif
                </li>
            @endforeach
        </ul>

        <h2>Adresse et participants</h2>
        @can('view-event-details', $event)
            <p>
                <strong>Adresse :</strong>
                {{ $event->address ?? 'Non renseignée' }}
            </p>
            @if (! $event->isConvention())
                <p><strong>Participants ({{ $event->participants->count() }}) :</strong></p>
                @if ($event->participants->isNotEmpty())
                    <ul>
                        @foreach ($event->participants as $participant)
                            <li>{{ $participant->name }}</li>
                        @endforeach
                    </ul>
                @else
                    <p>Aucun participant inscrit pour le moment.</p>
                @endif
            @endif
        @else
            <p>L'adresse exacte et la liste des participants sont visibles uniquement par l'hôte et les inscrits acceptés.</p>
        @endcan
    </article>

    @if ($seriesSiblings->isNotEmpty())
        <section class="card">
            <h2>Autres dates de cette série</h2>
            <ul>
                @foreach ($seriesSiblings as $sibling)
                    <li>
                        <a href="{{ route('events.show', $sibling) }}">
                            {{ $sibling->startsAt()?->translatedFormat('l j F Y à H\hi') ?? $sibling->title }}
                        </a>
                        @if ($sibling->title !== $event->title)
                            — {{ $sibling->title }}
                        @endif
                        <x-event-badges :event="$sibling" />
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if (auth()->check() && auth()->id() === $event->user_id)
        <section class="card">
            <h2>Gestion de l'évènement</h2>

            @can('manage-event', $event)
                <p>
                    <a href="{{ route('events.edit', $event) }}">Modifier l'évènement</a>
                    @if ($event->type === \App\Models\Event::TYPE_CAMPAIGN)
                        · <a href="{{ route('events.edit', $event) }}#sessions">Gérer les séances</a>
                    @endif
                </p>

                @if (! $event->isConvention())
                    <form method="POST" action="{{ route('events.toggle-registrations', $event) }}" style="margin-bottom: 1rem;">
                        @csrf
                        @method('PATCH')
                        <button type="submit">
                            {{ $event->registrations_closed ? 'Rouvrir les inscriptions' : 'Fermer les inscriptions' }}
                        </button>
                    </form>
                @endif

                <form method="POST" action="{{ route('events.cancel', $event) }}" style="margin-bottom: 1rem;">
                    @csrf
                    @method('PATCH')
                    @if ($event->isInSeries())
                        <p>
                            <label>
                                <input type="radio" name="scope" value="{{ \App\Models\Event::SCOPE_ONE }}" checked>
                                Annuler cette date seulement
                            </label>
                            <label style="margin-left: 1rem;">
                                <input type="radio" name="scope" value="{{ \App\Models\Event::SCOPE_SERIES }}">
                                Annuler toutes les dates à venir de la série ({{ $upcomingSeriesCount }})
                            </label>
                        </p>
                    @endif
                    <button type="submit" onclick="return confirm('Confirmer l\'annulation ?')">Annuler l'évènement</button>
                </form>
            @endcan

            @can('delete-event', $event)
                <form method="POST" action="{{ route('events.destroy', $event) }}" id="delete-form">
                    @csrf
                    @method('DELETE')
                    @if ($event->isInSeries())
                        <p>
                            <label>
                                <input type="radio" name="scope" value="{{ \App\Models\Event::SCOPE_ONE }}" checked>
                                Supprimer cette date seulement
                            </label>
                            <label style="margin-left: 1rem;">
                                <input type="radio" name="scope" value="{{ \App\Models\Event::SCOPE_SERIES }}">
                                Supprimer toutes les dates à venir de la série ({{ $upcomingSeriesCount }})
                            </label>
                        </p>
                    @endif
                    <button type="submit" onclick="return confirm('Supprimer définitivement ?')">Supprimer l'évènement</button>
                </form>
            @endcan
        </section>
    @endif

    <section class="card">
        <h2>Commentaires ({{ $event->comments->count() }})</h2>
        @forelse ($event->comments as $comment)
            <div style="border-top: 1px solid #eee; padding: .5rem 0;">
                <p>
                    <strong>{{ $comment->user->name }}</strong>
                    <small>— {{ $comment->created_at->translatedFormat('j F Y à H\hi') }}</small>
                </p>
                <p>{!! nl2br(e($comment->body)) !!}</p>
            </div>
        @empty
            <p>Aucun commentaire pour le moment.</p>
        @endforelse
    </section>
</x-layout>
