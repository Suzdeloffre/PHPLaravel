<?php

namespace App\Providers;

use App\Models\Comment;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('manage-event', fn (User $user, Event $event) =>
            $user->id === $event->user_id && ! $event->isCancelled());

        Gate::define('delete-event', fn (User $user, Event $event) =>
            $user->id === $event->user_id && ! $event->hasActiveRegistrations());

        Gate::define('register-event', fn (User $user, Event $event) =>
            $event->canRegister($user));

        Gate::define('view-event-details', fn (User $user, Event $event) =>   // adresse + liste des participants
            $event->isVisibleDetailsFor($user));

        Gate::define('manage-registration', fn (User $user, Registration $registration) =>
            $user->id === $registration->event->user_id);

        Gate::define('withdraw-registration', fn (User $user, Registration $registration) =>
            $user->id === $registration->user_id);

        Gate::define('delete-comment', fn (User $user, Comment $comment) =>   // auteur ou hôte (modération)
            $user->id === $comment->user_id || $user->id === $comment->event->user_id);

        Gate::define('admin', fn (User $user) => $user->is_admin);            // demandes d'ajout de jeux
    }
}
