<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\GameRequest;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'city' => ['nullable', 'string', 'max:100'],
            // Mot de passe optionnel : l'ancien n'est demandé que si on en saisit un nouveau.
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', 'min:8'],
        ]);

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'city' => isset($validated['city']) ? trim($validated['city']) : null,
        ]);

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];   // haché par le cast
        }

        // Nouvelle adresse : il faut la vérifier de nouveau (§6.2 bis).
        $emailChanged = $user->isDirty('email');
        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return redirect()->route('profile.edit')->with('status', $emailChanged
            ? 'Profil mis à jour. Un lien de vérification a été envoyé à votre nouvelle adresse.'
            : 'Profil mis à jour.');
    }

    public function confirmDelete(Request $request): View
    {
        $user = $request->user();
        $events = $this->eventsToCancel($user);

        return view('profile.delete', [
            'eventsCount' => $events->count(),
            'participantsCount' => Registration::query()
                ->whereIn('event_id', $events->pluck('id'))
                ->whereIn('status', Registration::ACTIVE_STATUSES)
                ->count(),
            'registrationsCount' => $user->registrations()->count(),
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        DB::transaction(function () use ($user) {
            // 1. Annuler les évènements à venir (non passés, non annulés), même sans inscrit
            $this->eventsToCancel($user)
                ->each(fn (Event $e) => $e->update(['status' => Event::STATUS_CANCELLED]));

            // 2. Supprimer toutes ses inscriptions
            $user->registrations()->delete();

            // 3. Supprimer ses demandes de jeu en attente
            $user->gameRequests()->where('status', GameRequest::STATUS_PENDING)->delete();

            // 4. Anonymiser (is_admin n'est pas fillable : forceFill)
            $user->forceFill([
                'name' => 'Utilisateur supprimé',
                'email' => 'deleted-'.$user->id.'@example.invalid',
                'password' => Str::random(64),     // haché par le cast : connexion impossible
                'city' => null,
                'is_admin' => false,
                'anonymized_at' => now(),
                'remember_token' => null,
            ])->save();
        });

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Votre compte a été supprimé.');
    }

    /** Évènements organisés, ouverts et pas encore passés. */
    private function eventsToCancel(User $user): Collection
    {
        return $user->hostedEvents()
            ->where('status', Event::STATUS_OPEN)
            ->with('sessions')
            ->get()
            ->reject(fn (Event $e) => $e->isPast())
            ->values();
    }
}
