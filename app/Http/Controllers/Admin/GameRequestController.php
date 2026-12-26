<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Game;
use App\Models\GameRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Gère les demandes d'ajout de jeux soumises par les hôtes (réservé aux administrateurs, §6.14).
 */
class GameRequestController extends Controller
{
    /**
     * Liste les demandes d'ajout de jeux en attente avec le nombre d'évènements concernés et les jeux proches.
     *
     * Entrée : aucune.
     * Sortie : vue admin.game-requests.index.
     */
    public function index(): View
    {
        Gate::authorize('admin');

        $requests = GameRequest::query()
            ->where('status', GameRequest::STATUS_PENDING)
            ->with('user')
            ->latest()
            ->get()
            ->map(function (GameRequest $gameRequest) {
                $gameRequest->events_count = Event::query()
                    ->whereNull('game_id')
                    ->where('game_label', $gameRequest->name)
                    ->count();

                $firstWord = explode(' ', trim($gameRequest->name))[0];
                $searchPrefix = mb_substr($firstWord, 0, 4);

                $gameRequest->similar_games = Game::query()
                    ->where('name', 'like', '%'.$gameRequest->name.'%')
                    ->when(mb_strlen($searchPrefix) >= 3, fn ($query) => $query->orWhere('name', 'like', '%'.$searchPrefix.'%'))
                    ->orderBy('name')
                    ->limit(5)
                    ->get();

                return $gameRequest;
            });

        $existingGames = Game::query()->orderBy('name')->get();

        return view('admin.game-requests.index', [
            'requests' => $requests,
            'existingGames' => $existingGames,
        ]);
    }

    /**
     * Valide une demande d'ajout : crée ou réutilise le jeu et rattache les évènements qui utilisaient le nom libre.
     *
     * Entrées : $request (nom corrigé ou existing_game_id), $gameRequest (demande à valider).
     * Sortie : redirection vers la liste des demandes.
     */
    public function approve(Request $request, GameRequest $gameRequest): RedirectResponse
    {
        Gate::authorize('admin');

        $validated = $request->validate([
            'existing_game_id' => ['nullable', 'exists:games,id'],
            'name' => ['nullable', 'string', 'max:100'],
        ]);

        $gameName = filled($validated['name'] ?? null)
            ? trim($validated['name'])
            : $gameRequest->name;

        $game = DB::transaction(function () use ($validated, $gameName, $gameRequest) {
            $resolvedGame = ! empty($validated['existing_game_id'])
                ? Game::findOrFail($validated['existing_game_id'])
                : Game::firstOrCreate(['name' => $gameName]);

            Event::query()
                ->whereNull('game_id')
                ->where('game_label', $gameRequest->name)
                ->update([
                    'game_id' => $resolvedGame->id,
                    'game_label' => null,
                ]);

            $gameRequest->update(['status' => GameRequest::STATUS_APPROVED]);

            return $resolvedGame;
        });

        return redirect()->route('admin.game-requests.index')
            ->with('status', "Le jeu « {$game->name} » a été validé et rattaché aux évènements concernés.");
    }

    /**
     * Refuse une demande d'ajout de jeu sans modifier les évènements existants.
     *
     * Entrée : $gameRequest (demande à refuser).
     * Sortie : redirection vers la liste des demandes.
     */
    public function reject(GameRequest $gameRequest): RedirectResponse
    {
        Gate::authorize('admin');

        $gameRequest->update(['status' => GameRequest::STATUS_REJECTED]);

        return redirect()->route('admin.game-requests.index')
            ->with('status', "La demande « {$gameRequest->name} » a été refusée.");
    }
}
