<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Game;
use App\Services\EventQueryBuilder;
use App\Services\EventSeriesService;
use App\Services\EventValidationRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Gère le catalogue, le CRUD, les séries, l'annulation et la fermeture des inscriptions des évènements.
 */
class EventController extends Controller
{
    /**
     * Affiche le catalogue paginé des évènements avec recherche et filtres (§6.4).
     *
     * Entrée : $request (requête HTTP avec paramètres de recherche/filtres).
     * Sortie : vue events.index.
     */
    public function index(Request $request): View
    {
        $query = EventQueryBuilder::baseListingQuery();
        EventQueryBuilder::applyCatalogueFilters($query, $request);
        EventQueryBuilder::applyCityFirstOrdering($query, $request->user()?->city);

        $events = $query->paginate(12)->withQueryString();
        $games = Game::query()->orderBy('name')->get();

        return view('events.index', [
            'events' => $events,
            'games' => $games,
        ]);
    }

    /**
     * Affiche le formulaire de création d'un évènement (§6.5).
     *
     * Entrée : aucune.
     * Sortie : vue events.create.
     */
    public function create(): View
    {
        return view('events.create', [
            'games' => Game::query()->orderBy('name')->get(),
            'frequencies' => EventValidationRules::frequencyLabels(),
        ]);
    }

    /**
     * Calcule et renvoie en session l'aperçu des dates d'une série avant création (§6.6).
     *
     * Entrée : $request (requête HTTP contenant starts_at, until, frequency).
     * Sortie : redirection vers le formulaire de création avec les dates en session flash.
     */
    public function preview(Request $request): RedirectResponse
    {
        $validated = $request->validate(EventValidationRules::previewRules());

        $dates = array_map(
            fn (Carbon $date) => $date->toIso8601String(),
            Event::generateSeries(
                Carbon::parse($validated['starts_at']),
                Carbon::parse($validated['until']),
                $validated['frequency'],
            ),
        );

        return redirect()->route('events.create')
            ->withInput()
            ->with('preview', $dates);
    }

    /**
     * Valide et enregistre un nouvel évènement ou toute une série de rencontres régulières (§6.5, §6.6, §6.14).
     *
     * Entrée : $request (requête HTTP du formulaire de création).
     * Sortie : redirection vers la page de l'évènement créé.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(EventValidationRules::createRules());

        $result = EventSeriesService::createSingleOrSeries(
            $request->user(),
            $validated,
            $request->boolean('generate_series'),
            $request->boolean('request_game'),
        );

        $statusMessage = $result['count'] > 1
            ? "{$result['count']} évènements de la série ont été créés."
            : 'Évènement créé.';

        return redirect()->route('events.show', $result['event'])
            ->with('status', $statusMessage);
    }

    /**
     * Affiche la fiche détaillée d'un évènement (§6.4, §6.6, §6.7, §7.2).
     *
     * Entrée : $event (modèle résolu par route model binding).
     * Sortie : vue events.show.
     */
    public function show(Event $event): View
    {
        $event->load(['game', 'host', 'sessions', 'participants', 'comments.user']);

        $seriesSiblings = $event->isInSeries()
            ? $event->seriesSiblings()
                ->where('id', '!=', $event->id)
                ->with('sessions')
                ->withMin('sessions', 'starts_at')
                ->orderBy('sessions_min_starts_at')
                ->get()
            : collect();

        $upcomingSeriesCount = $event->isInSeries()
            ? $event->targetsFor(Event::SCOPE_SERIES)->count()
            : 1;

        return view('events.show', [
            'event' => $event,
            'seriesSiblings' => $seriesSiblings,
            'upcomingSeriesCount' => $upcomingSeriesCount,
        ]);
    }

    /**
     * Affiche le formulaire d'édition d'un évènement et les séances d'une campagne (§6.5, §6.6).
     *
     * Entrée : $event (évènement à modifier).
     * Sortie : vue events.edit.
     */
    public function edit(Event $event): View
    {
        Gate::authorize('manage-event', $event);

        $event->load(['game', 'sessions']);
        $upcomingSeriesCount = $event->isInSeries()
            ? $event->targetsFor(Event::SCOPE_SERIES)->count()
            : 1;

        return view('events.edit', [
            'event' => $event,
            'games' => Game::query()->orderBy('name')->get(),
            'upcomingSeriesCount' => $upcomingSeriesCount,
        ]);
    }

    /**
     * Met à jour un évènement seul ou toutes les dates à venir de sa série (§6.5, §6.6).
     *
     * Entrées : $request (données du formulaire), $event (évènement de référence).
     * Sortie : redirection vers la fiche de l'évènement ou retour avec erreurs.
     */
    public function update(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('manage-event', $event);

        $scope = $event->isInSeries()
            ? $request->input('scope', Event::SCOPE_ONE)
            : Event::SCOPE_ONE;

        $validated = $request->validate(
            EventValidationRules::updateRules($event, $scope),
            EventValidationRules::updateMessages(),
        );

        $targets = $event->targetsFor($scope);
        foreach ($targets as $target) {
            Gate::authorize('manage-event', $target);
        }

        if ($scope === Event::SCOPE_SERIES) {
            if (! $event->isConvention()) {
                $maxPlayersError = EventSeriesService::validateSeriesMaxPlayers($targets, (int) $validated['max_players']);
                if ($maxPlayersError !== null) {
                    return back()->withInput()->withErrors(['max_players' => $maxPlayersError]);
                }
            }

            $shiftDays = isset($validated['shift_days']) ? (int) $validated['shift_days'] : null;
            $newStartTime = ! empty($validated['starts_at']) ? Carbon::parse($validated['starts_at']) : null;
            $shiftError = EventSeriesService::validateSeriesShift($event, $targets, $shiftDays, $newStartTime);

            if ($shiftError !== null) {
                return back()->withInput()->withErrors(['shift_days' => $shiftError]);
            }
        }

        EventSeriesService::applyUpdates(
            $event,
            $targets,
            $scope,
            $validated,
            $request->boolean('request_game'),
            $request->user(),
        );

        $statusMessage = $scope === Event::SCOPE_SERIES && $targets->count() > 1
            ? "{$targets->count()} dates de la série ont été mises à jour."
            : 'Évènement mis à jour.';

        return redirect()->route('events.show', $event)->with('status', $statusMessage);
    }

    /**
     * Supprime un évènement seul ou toutes les dates à venir d'une série si aucun inscrit actif (§6.6, §6.7).
     *
     * Entrées : $request (contenant éventuellement scope), $event (évènement cible).
     * Sortie : redirection vers le catalogue ou retour avec erreurs si bloqué.
     */
    public function destroy(Request $request, Event $event): RedirectResponse
    {
        $scope = $event->isInSeries()
            ? $request->input('scope', Event::SCOPE_ONE)
            : Event::SCOPE_ONE;

        $request->validate([
            'scope' => ['nullable', Rule::in([Event::SCOPE_ONE, Event::SCOPE_SERIES])],
        ]);

        if ($scope === Event::SCOPE_ONE) {
            Gate::authorize('delete-event', $event);
            $event->delete();

            return redirect()->route('events.index')->with('status', 'Évènement supprimé.');
        }

        $targets = $event->targetsFor(Event::SCOPE_SERIES);

        // Vérifie d'abord que l'utilisateur est bien l'hôte de toutes les dates visées.
        foreach ($targets as $target) {
            if ($request->user()->id !== $target->user_id) {
                abort(403);
            }
        }

        $blocking = $targets->filter(fn (Event $target) => $target->hasActiveRegistrations());
        if ($blocking->isNotEmpty()) {
            $blockingDates = $blocking
                ->map(fn (Event $target) => $target->startsAt()?->translatedFormat('l j F'))
                ->filter()
                ->join(', ');

            return back()->withErrors([
                'series' => "Impossible de supprimer la série : il y a des inscrits sur les dates à venir suivantes : {$blockingDates}. Vous pouvez annuler la série à la place.",
            ]);
        }

        foreach ($targets as $target) {
            Gate::authorize('delete-event', $target);
        }

        DB::transaction(function () use ($targets) {
            foreach ($targets as $target) {
                $target->delete();
            }
        });

        return redirect()->route('events.index')->with('status', 'Série supprimée.');
    }

    /**
     * Annule un évènement seul ou toutes les dates à venir non annulées de sa série (§6.6, §6.7).
     *
     * Entrées : $request (contenant éventuellement scope), $event (évènement cible).
     * Sortie : redirection vers la fiche de l'évènement.
     */
    public function cancel(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('manage-event', $event);

        $scope = $event->isInSeries()
            ? $request->input('scope', Event::SCOPE_ONE)
            : Event::SCOPE_ONE;

        $request->validate([
            'scope' => ['nullable', Rule::in([Event::SCOPE_ONE, Event::SCOPE_SERIES])],
        ]);

        $targets = $event->targetsFor($scope);
        foreach ($targets as $target) {
            Gate::authorize('manage-event', $target);
        }

        DB::transaction(function () use ($targets) {
            foreach ($targets as $target) {
                $target->update(['status' => Event::STATUS_CANCELLED]);
            }
        });

        $statusMessage = $scope === Event::SCOPE_SERIES && $targets->count() > 1
            ? "{$targets->count()} dates de la série ont été annulées."
            : 'Évènement annulé.';

        return redirect()->route('events.show', $event)->with('status', $statusMessage);
    }

    /**
     * Inverse la fermeture manuelle des inscriptions d'un évènement (§6.10).
     *
     * Entrée : $event (évènement cible).
     * Sortie : redirection vers la page précédente.
     */
    public function toggleRegistrations(Event $event): RedirectResponse
    {
        Gate::authorize('manage-event', $event);

        if ($event->isConvention()) {
            return back();
        }

        $event->update(['registrations_closed' => ! $event->registrations_closed]);

        return back()->with(
            'status',
            $event->registrations_closed ? 'Les inscriptions sont maintenant fermées.' : 'Les inscriptions sont rouvertes.'
        );
    }

    /**
     * Page « Mes évènements » (Partie C, §6.12).
     */
    public function mine(Request $request): View
    {
        abort(501); // TODO §6.12 (Partie C)
    }
}
