<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventSession;
use App\Services\EventValidationRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Gère l'ajout, la modification et la suppression des séances d'une campagne (§6.5).
 */
class EventSessionController extends Controller
{
    /**
     * Ajoute une nouvelle séance à une campagne.
     *
     * Entrées : $request (starts_at, ends_at), $event (campagne parente).
     * Sortie : redirection vers la page précédente avec message flash ou erreurs.
     */
    public function store(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('manage-event', $event);

        if ($event->type !== Event::TYPE_CAMPAIGN) {
            return back()->withErrors(['session' => 'Seules les campagnes peuvent avoir plusieurs séances.']);
        }

        $validated = $request->validate(EventValidationRules::sessionRules());

        $event->sessions()->create([
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'] ?? null,
        ]);

        return back()->with('status', 'Séance ajoutée.');
    }

    /**
     * Modifie une séance à venir d'un évènement.
     *
     * Entrées : $request (starts_at, ends_at), $session (séance à modifier).
     * Sortie : redirection vers la page précédente avec message flash ou erreurs.
     */
    public function update(Request $request, EventSession $session): RedirectResponse
    {
        $event = $session->event;
        Gate::authorize('manage-event', $event);

        if ($session->starts_at->lt(now())) {
            return back()->withErrors(['session' => 'Impossible de modifier une séance déjà passée.']);
        }

        $validated = $request->validate(EventValidationRules::sessionRules());

        $session->update([
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'] ?? null,
        ]);

        return back()->with('status', 'Séance mise à jour.');
    }

    /**
     * Supprime une séance, sauf s'il s'agit de la dernière séance restante de l'évènement.
     *
     * Entrée : $session (séance à supprimer).
     * Sortie : redirection vers la page précédente avec message flash ou erreurs.
     */
    public function destroy(EventSession $session): RedirectResponse
    {
        $event = $session->event;
        Gate::authorize('manage-event', $event);

        if ($event->sessions()->count() <= 1) {
            return back()->withErrors(['session' => 'Impossible de supprimer la dernière séance restante.']);
        }

        $session->delete();

        return back()->with('status', 'Séance supprimée.');
    }
}
