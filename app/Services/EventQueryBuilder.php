<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Construit les requêtes de liste d'évènements (accueil et catalogue).
 */
class EventQueryBuilder
{
    /**
     * Crée la requête de base pour les évènements ouverts avec pré-chargement des relations et compteurs.
     *
     * Entrée : aucune.
     * Sortie : Builder Eloquent configuré pour éviter le problème N+1.
     */
    public static function baseListingQuery(): Builder
    {
        return Event::query()
            ->with(['game', 'host', 'sessions'])
            ->withMin('sessions', 'starts_at')
            ->withCount([
                'registrations as participants_count' => fn (Builder $query) => $query->whereIn('status', Registration::COUNTED_STATUSES),
            ])
            ->where('status', Event::STATUS_OPEN);
    }

    /**
     * Applique le tri « ville de l'utilisateur en premier, puis par date de première séance ».
     *
     * Entrées : $query (requête Eloquent), $userCity (ville de l'utilisateur connecté ou null).
     * Sortie : Builder Eloquent trié.
     */
    public static function applyCityFirstOrdering(Builder $query, ?string $userCity): Builder
    {
        if (filled($userCity)) {
            // Paramètre lié (?) pour prévenir toute injection SQL.
            $query->orderByRaw('CASE WHEN events.city = ? THEN 0 ELSE 1 END', [trim($userCity)]);
        }

        return $query->orderBy('sessions_min_starts_at');
    }

    /**
     * Applique les filtres du catalogue (passés, recherche texte, jeu, type, ville, date).
     *
     * Entrées : $query (requête Eloquent), $request (requête HTTP contenant les paramètres de filtre).
     * Sortie : Builder Eloquent filtré.
     */
    public static function applyCatalogueFilters(Builder $query, Request $request): Builder
    {
        if (! $request->boolean('include_past')) {
            $query->upcoming();
        }

        if ($request->filled('q')) {
            $searchTerm = '%'.trim($request->string('q')->toString()).'%';

            // Parenthèses explicites via closure pour éviter que OR ne fasse sauter les autres filtres.
            $query->where(function (Builder $subQuery) use ($searchTerm) {
                $subQuery->where('title', 'like', $searchTerm)
                    ->orWhere('game_label', 'like', $searchTerm)
                    ->orWhereHas('game', fn (Builder $gameQuery) => $gameQuery->where('name', 'like', $searchTerm));
            });
        }

        if ($request->filled('game_id')) {
            $query->where('game_id', $request->integer('game_id'));
        }

        if ($request->filled('type') && array_key_exists($request->string('type')->toString(), Event::TYPES)) {
            $query->where('type', $request->string('type')->toString());
        }

        if ($request->filled('city')) {
            $query->where('city', trim($request->string('city')->toString()));
        }

        if ($request->filled('date')) {
            $date = $request->date('date');
            if ($date !== null) {
                $query->whereHas('sessions', fn (Builder $sessionQuery) => $sessionQuery->whereDate('starts_at', $date));
            }
        }

        return $query;
    }
}
