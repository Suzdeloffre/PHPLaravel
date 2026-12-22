<?php

use App\Http\Controllers\Admin\GameRequestController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventSessionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

// Routes nommées : toujours route('nom') dans les vues, jamais d'URL en dur (§5.1).

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/events', [EventController::class, 'index'])->name('events.index');

// --- Invités (§6.1, §6.2, §6.2 bis) ---
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->name('login.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])
        ->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

// --- Connectés (email vérifié ou non) ---
Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');

    // Vérification d'email (§6.2 bis)
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')->name('verification.send');

    // Profil (§6.3)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/delete', [ProfileController::class, 'confirmDelete'])->name('profile.delete');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Mes pages (§6.12)
    Route::get('/me/events', [EventController::class, 'mine'])->name('me.events');
    Route::get('/me/registrations', [RegistrationController::class, 'index'])->name('me.registrations');

    // Administration (§6.14) : Gate::authorize('admin') dans chaque méthode
    Route::get('/admin/game-requests', [GameRequestController::class, 'index'])->name('admin.game-requests.index');
    Route::patch('/admin/game-requests/{gameRequest}/approve', [GameRequestController::class, 'approve'])->name('admin.game-requests.approve');
    Route::patch('/admin/game-requests/{gameRequest}/reject', [GameRequestController::class, 'reject'])->name('admin.game-requests.reject');
});

// --- Connectés avec email vérifié : routes qui écrivent (§4.2) ---
Route::middleware(['auth', 'verified'])->group(function () {
    // Évènements (§6.5 à §6.7) — /events/create AVANT /events/{event}
    Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
    Route::post('/events/preview', [EventController::class, 'preview'])->name('events.preview');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
    Route::patch('/events/{event}', [EventController::class, 'update'])->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');
    Route::patch('/events/{event}/cancel', [EventController::class, 'cancel'])->name('events.cancel');
    Route::patch('/events/{event}/registrations-closed', [EventController::class, 'toggleRegistrations'])->name('events.toggle-registrations');

    // Séances d'une campagne (§6.6)
    Route::post('/events/{event}/sessions', [EventSessionController::class, 'store'])->name('sessions.store');
    Route::patch('/sessions/{session}', [EventSessionController::class, 'update'])->name('sessions.update');
    Route::delete('/sessions/{session}', [EventSessionController::class, 'destroy'])->name('sessions.destroy');

    // Inscriptions (§6.8 à §6.10)
    Route::post('/events/{event}/registrations', [RegistrationController::class, 'store'])->name('registrations.store');
    Route::patch('/registrations/{registration}/withdraw', [RegistrationController::class, 'withdraw'])->name('registrations.withdraw');
    Route::patch('/registrations/{registration}/accept', [RegistrationController::class, 'accept'])->name('registrations.accept');
    Route::patch('/registrations/{registration}/refuse', [RegistrationController::class, 'refuse'])->name('registrations.refuse');
    Route::patch('/registrations/{registration}/remove', [RegistrationController::class, 'remove'])->name('registrations.remove');

    // Commentaires (§6.11)
    Route::post('/events/{event}/comments', [CommentController::class, 'store'])->name('comments.store');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
});

// Public, déclaré en dernier pour ne pas capturer /events/create
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
