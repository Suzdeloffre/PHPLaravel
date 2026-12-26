<?php

namespace App\Services;

use App\Models\Event;
use App\Models\GameRequest;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Gère la création et la modification transactionnelle des évènements et des séries.
 */
class EventSeriesService
{
    /**
     * Crée un évènement unique ou une série de rencontres régulières dans une transaction.
     *
     * Entrées : $host (utilisateur organisateur), $validated (données validées),
     *           $generateSeries (vrai pour générer toute la série), $requestGame (vrai pour demander l'ajout du jeu).
     * Sortie : tableau ['event' => premier Event créé, 'count' => nombre d'évènements créés].
     */
    public static function createSingleOrSeries(User $host, array $validated, bool $generateSeries, bool $requestGame): array
    {
        $attributes = self::extractEventAttributes($validated, includeType: true);
        $firstStart = Carbon::parse($validated['starts_at']);
        $firstEnd = ! empty($validated['ends_at']) ? Carbon::parse($validated['ends_at']) : null;
        $durationMinutes = $firstEnd ? $firstStart->diffInMinutes($firstEnd) : null;

        return DB::transaction(function () use ($host, $attributes, $validated, $generateSeries, $requestGame, $firstStart, $firstEnd, $durationMinutes) {
            self::createGameRequestIfNeeded($host, $attributes['game_label'], $requestGame);

            if ($attributes['type'] === Event::TYPE_REGULAR && $generateSeries) {
                $dates = Event::generateSeries($firstStart, Carbon::parse($validated['until']), $validated['frequency']);
                $seriesId = (string) Str::uuid();
                $firstEvent = null;

                foreach ($dates as $date) {
                    $createdEvent = $host->hostedEvents()->create($attributes + ['series_id' => $seriesId]);
                    $createdEvent->sessions()->create([
                        'starts_at' => $date,
                        'ends_at' => $durationMinutes !== null ? $date->copy()->addMinutes($durationMinutes) : null,
                    ]);

                    $firstEvent ??= $createdEvent;
                }

                return ['event' => $firstEvent, 'count' => count($dates)];
            }

            $event = $host->hostedEvents()->create($attributes);
            $event->sessions()->create([
                'starts_at' => $firstStart,
                'ends_at' => $firstEnd,
            ]);

            return ['event' => $event, 'count' => 1];
        });
    }

    /**
     * Vérifie que le nouveau maximum de joueurs n'est inférieur au nombre d'inscrits d'aucune date visée.
     *
     * Entrées : $targets (collection des Event visés), $maxPlayers (nouveau maximum souhaité).
     * Sortie : message d'erreur citant la date bloquante, ou null si valide.
     */
    public static function validateSeriesMaxPlayers(Collection $targets, int $maxPlayers): ?string
    {
        foreach ($targets as $target) {
            $count = $target->participantsCount();
            if ($count > $maxPlayers) {
                $dateLabel = $target->startsAt()?->translatedFormat('l j F') ?? 'cette date';

                return "Le {$dateLabel} a déjà {$count} inscrits, le maximum ne peut pas être abaissé à {$maxPlayers}.";
            }
        }

        return null;
    }

    /**
     * Vérifie que le décalage en jours (et l'heure éventuelle) ne crée ni date passée ni collision dans la série.
     *
     * Entrées : $event (évènement de référence), $targets (dates visées), $shiftDays (décalage), $newStartTime (nouvelle heure optionnelle).
     * Sortie : message d'erreur citant la date en cause, ou null si valide.
     */
    public static function validateSeriesShift(Event $event, Collection $targets, ?int $shiftDays, ?Carbon $newStartTime): ?string
    {
        if ($shiftDays === null && $newStartTime === null) {
            return null;
        }

        // Jours déjà occupés par les dates de la série restées hors du décalage (passées ou annulées).
        $excludedDays = $event->seriesSiblings()
            ->with('sessions')
            ->whereNotIn('id', $targets->pluck('id'))
            ->get()
            ->flatMap(fn (Event $sibling) => $sibling->sessions->map(fn ($session) => $session->starts_at->toDateString()))
            ->unique()
            ->all();

        foreach ($targets as $target) {
            $session = $target->sessions->first();
            if ($session === null) {
                continue;
            }

            $shiftedStart = $session->starts_at->copy()->addDays($shiftDays ?? 0);
            if ($newStartTime !== null) {
                $shiftedStart->setTimeFrom($newStartTime);
            }

            if ($shiftedStart->lt(now())) {
                $dateLabel = $session->starts_at->translatedFormat('l j F Y');

                return "Le décalage ferait tomber la séance du {$dateLabel} dans le passé.";
            }

            if ($shiftDays !== null && in_array($shiftedStart->toDateString(), $excludedDays, true)) {
                $dateLabel = $shiftedStart->translatedFormat('l j F Y');

                return "Le décalage ferait tomber une séance le même jour qu'une autre date de la série ({$dateLabel}).";
            }
        }

        return null;
    }

    /**
     * Applique les modifications validées sur une date ou sur toute la série à venir dans une transaction.
     *
     * Entrées : $event (évènement édité), $targets (évènements cibles), $scope (one ou series),
     *           $validated (données validées), $requestGame (demande d'ajout de jeu), $user (hôte).
     * Sortie : void.
     */
    public static function applyUpdates(Event $event, Collection $targets, string $scope, array $validated, bool $requestGame, User $user): void
    {
        $attributes = self::extractEventAttributes($validated, includeType: false, isConvention: $event->isConvention());
        $shiftDays = isset($validated['shift_days']) ? (int) $validated['shift_days'] : null;
        $newStart = ! empty($validated['starts_at']) ? Carbon::parse($validated['starts_at']) : null;
        $newEnd = ! empty($validated['ends_at']) ? Carbon::parse($validated['ends_at']) : null;
        $newDurationMinutes = ($newStart && $newEnd) ? $newStart->diffInMinutes($newEnd) : null;

        DB::transaction(function () use ($event, $targets, $scope, $attributes, $shiftDays, $newStart, $newEnd, $newDurationMinutes, $requestGame, $user) {
            self::createGameRequestIfNeeded($user, $attributes['game_label'], $requestGame);

            foreach ($targets as $target) {
                $target->update($attributes);

                if ($target->type === Event::TYPE_CAMPAIGN) {
                    continue;
                }

                $session = $target->sessions->first();
                if ($session === null) {
                    continue;
                }

                if ($scope === Event::SCOPE_ONE && $newStart !== null) {
                    $startChanged = ! $newStart->equalTo($session->starts_at);
                    $endChanged = ($newEnd === null) !== ($session->ends_at === null)
                        || ($newEnd !== null && $session->ends_at !== null && ! $newEnd->equalTo($session->ends_at));

                    if ($startChanged || $endChanged) {
                        $session->update([
                            'starts_at' => $newStart,
                            'ends_at' => $newEnd,
                        ]);
                    }
                } elseif ($scope === Event::SCOPE_SERIES && ($shiftDays !== null || $newStart !== null)) {
                    $updatedStart = $session->starts_at->copy()->addDays($shiftDays ?? 0);
                    if ($newStart !== null) {
                        $updatedStart->setTimeFrom($newStart);
                    }

                    $updatedEnd = null;
                    if ($newDurationMinutes !== null) {
                        $updatedEnd = $updatedStart->copy()->addMinutes($newDurationMinutes);
                    } elseif ($session->ends_at !== null) {
                        $existingDuration = $session->starts_at->diffInMinutes($session->ends_at);
                        $updatedEnd = $updatedStart->copy()->addMinutes($existingDuration);
                    }

                    $startChanged = ! $updatedStart->equalTo($session->starts_at);
                    $endChanged = ($updatedEnd === null) !== ($session->ends_at === null)
                        || ($updatedEnd !== null && $session->ends_at !== null && ! $updatedEnd->equalTo($session->ends_at));

                    if ($startChanged || $endChanged) {
                        $session->update([
                            'starts_at' => $updatedStart,
                            'ends_at' => $updatedEnd,
                        ]);
                    }
                }
            }
        });
    }

    /**
     * Crée une demande d'ajout de jeu en attente si l'hôte l'a cochée et a saisi un nom libre.
     *
     * Entrées : $user (demandeur), $gameLabel (nom libre du jeu ou null), $requestGame (case cochée).
     * Sortie : void.
     */
    public static function createGameRequestIfNeeded(User $user, ?string $gameLabel, bool $requestGame): void
    {
        if (! $requestGame || ! filled($gameLabel)) {
            return;
        }

        GameRequest::firstOrCreate(
            ['name' => trim($gameLabel), 'status' => GameRequest::STATUS_PENDING],
            ['user_id' => $user->id],
        );
    }

    /**
     * Extrait et nettoie les attributs autorisés pour un Event (sans user_id, status ni registrations_closed).
     *
     * Entrées : $validated (données validées), $includeType (inclure type à la création), $isConvention (cas édition).
     * Sortie : tableau des attributs prêts pour Eloquent.
     */
    private static function extractEventAttributes(array $validated, bool $includeType, bool $isConvention = false): array
    {
        $convention = $includeType
            ? (($validated['type'] ?? null) === Event::TYPE_CONVENTION)
            : $isConvention;

        $gameId = ! empty($validated['game_id']) ? (int) $validated['game_id'] : null;
        $gameLabel = $gameId === null && filled($validated['game_label'] ?? null)
            ? trim($validated['game_label'])
            : null;

        $attributes = [
            'title' => trim($validated['title']),
            'description' => trim($validated['description']),
            'game_id' => $gameId,
            'game_label' => $gameLabel,
            'city' => trim($validated['city']),
            'address' => filled($validated['address'] ?? null) ? trim($validated['address']) : null,
            'acceptance_mode' => $convention ? null : ($validated['acceptance_mode'] ?? null),
            'min_players' => $convention ? null : (isset($validated['min_players']) ? (int) $validated['min_players'] : null),
            'max_players' => $convention ? null : (isset($validated['max_players']) ? (int) $validated['max_players'] : null),
        ];

        if ($includeType) {
            $attributes['type'] = $validated['type'];
        }

        return $attributes;
    }
}
