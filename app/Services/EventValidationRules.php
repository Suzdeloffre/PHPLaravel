<?php

namespace App\Services;

use App\Models\Event;
use Illuminate\Validation\Rule;

/**
 * Centralise les règles et messages de validation pour les évènements et leurs séances.
 */
class EventValidationRules
{
    /**
     * Retourne les fréquences autorisées pour la génération d'une série.
     *
     * Entrée : aucune.
     * Sortie : tableau des constantes de fréquence.
     */
    public static function allowedFrequencies(): array
    {
        return [
            Event::FREQ_WEEKLY,
            Event::FREQ_BIWEEKLY,
            Event::FREQ_MONTHLY_NTH,
            Event::FREQ_MONTHLY_LAST,
        ];
    }

    /**
     * Retourne les libellés français des fréquences pour les listes déroulantes.
     *
     * Entrée : aucune.
     * Sortie : tableau associatif [constante => libellé].
     */
    public static function frequencyLabels(): array
    {
        return [
            Event::FREQ_WEEKLY => 'Chaque semaine',
            Event::FREQ_BIWEEKLY => 'Toutes les 2 semaines',
            Event::FREQ_MONTHLY_NTH => 'Le même jour du mois (ex. 2e mardi)',
            Event::FREQ_MONTHLY_LAST => 'Le dernier jour de la semaine du mois',
        ];
    }

    /**
     * Retourne les règles de validation pour la création d'un évènement ou d'une série.
     *
     * Entrée : aucune.
     * Sortie : tableau de règles Laravel.
     */
    public static function createRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:5000'],
            'type' => ['required', Rule::in(array_keys(Event::TYPES))],
            'game_id' => ['nullable', 'exists:games,id'],
            'game_label' => ['nullable', 'prohibits:game_id', 'string', 'max:100'],
            'request_game' => ['boolean'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'acceptance_mode' => ['exclude_if:type,convention', 'required', Rule::in([Event::MODE_AUTO, Event::MODE_MANUAL])],
            'min_players' => ['exclude_if:type,convention', 'required', 'integer', 'min:1'],
            'max_players' => ['exclude_if:type,convention', 'required', 'integer', 'gte:min_players', 'max:100'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'generate_series' => ['boolean'],
            'frequency' => ['exclude_unless:generate_series,1', 'required', Rule::in(self::allowedFrequencies())],
            'until' => ['exclude_unless:generate_series,1', 'required', 'date', 'after:starts_at'],
        ];
    }

    /**
     * Retourne les règles de validation pour l'aperçu des dates d'une série.
     *
     * Entrée : aucune.
     * Sortie : tableau de règles Laravel.
     */
    public static function previewRules(): array
    {
        return [
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'frequency' => ['required', Rule::in(self::allowedFrequencies())],
            'until' => ['required', 'date', 'after:starts_at'],
        ];
    }

    /**
     * Retourne les règles de validation pour la modification d'un évènement ou d'une série.
     * Le type n'est jamais modifiable (§6.5).
     *
     * Entrées : $event (évènement en cours d'édition), $scope (portée : one ou series).
     * Sortie : tableau de règles Laravel.
     */
    public static function updateRules(Event $event, string $scope): array
    {
        $rules = [
            'scope' => ['nullable', Rule::in([Event::SCOPE_ONE, Event::SCOPE_SERIES])],
            'title' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:5000'],
            'game_id' => ['nullable', 'exists:games,id'],
            'game_label' => ['nullable', 'prohibits:game_id', 'string', 'max:100'],
            'request_game' => ['boolean'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
        ];

        if (! $event->isConvention()) {
            $maxPlayerRules = ['required', 'integer', 'gte:min_players', 'max:100'];

            if ($scope === Event::SCOPE_ONE) {
                $minAllowedMax = max(1, $event->participantsCount());
                $maxPlayerRules[] = 'min:'.$minAllowedMax;
            }

            $rules['acceptance_mode'] = ['required', Rule::in([Event::MODE_AUTO, Event::MODE_MANUAL])];
            $rules['min_players'] = ['required', 'integer', 'min:1'];
            $rules['max_players'] = $maxPlayerRules;
        }

        if ($scope === Event::SCOPE_SERIES) {
            $rules['shift_days'] = ['nullable', 'integer', 'between:-30,30', 'not_in:0'];
        }

        return $rules;
    }

    /**
     * Retourne les messages métier personnalisés pour la modification d'un évènement (§0.2).
     *
     * Entrée : aucune.
     * Sortie : tableau associatif [champ.règle => message].
     */
    public static function updateMessages(): array
    {
        return [
            'max_players.min' => 'Vous avez déjà :min inscrits, le maximum ne peut pas être plus bas.',
        ];
    }

    /**
     * Retourne les règles de validation pour une séance de campagne.
     *
     * Entrée : aucune.
     * Sortie : tableau de règles Laravel.
     */
    public static function sessionRules(): array
    {
        return [
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
        ];
    }
}
