<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Rencontres jeux' }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; color: #222; background: #fafafa; }
        nav { display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; padding: .75rem 1.5rem; background: #2d3748; }
        nav a, nav button { color: #fff; text-decoration: none; background: none; border: 0; font: inherit; cursor: pointer; padding: 0; }
        nav .spacer { flex: 1; }
        main { max-width: 960px; margin: 1.5rem auto; padding: 0 1rem; }
        .flash { padding: .75rem 1rem; margin-bottom: 1rem; border-radius: 4px; }
        .flash-status { background: #e6fffa; border: 1px solid #38b2ac; }
        .flash-error { background: #fff5f5; border: 1px solid #e53e3e; }
        .flash-warning { background: #fffbea; border: 1px solid #d69e2e; }
        .card { background: #fff; border: 1px solid #ddd; border-radius: 6px; padding: 1rem; margin-bottom: 1rem; }
        .card.is-past { opacity: .55; }
        .badge { display: inline-block; font-size: .75rem; padding: .1rem .5rem; border-radius: 999px; margin-right: .25rem; background: #edf2f7; }
        .badge-danger { background: #fed7d7; } .badge-warning { background: #feebc8; } .badge-muted { background: #e2e8f0; }
        .form-error { color: #c53030; font-size: .875rem; }
    </style>
</head>
<body>
    <nav>
        <a href="{{ route('home') }}"><strong>Rencontres jeux</strong></a>
        <a href="{{ route('events.index') }}">Catalogue</a>

        @auth
            <a href="{{ route('events.create') }}">Créer un évènement</a>
            <a href="{{ route('me.events') }}">Mes évènements</a>
            <a href="{{ route('me.registrations') }}">Mes inscriptions</a>
            @can('admin')
                {{-- TODO §7.1 : afficher le nombre de demandes en attente --}}
                <a href="{{ route('admin.game-requests.index') }}">Demandes de jeux</a>
            @endcan
            <span class="spacer"></span>
            <a href="{{ route('profile.edit') }}">Profil</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Déconnexion</button>
            </form>
        @endauth

        @guest
            <span class="spacer"></span>
            <a href="{{ route('login') }}">Connexion</a>
            <a href="{{ route('register') }}">Inscription</a>
        @endguest
    </nav>

    <main>
        @auth
            @unless (auth()->user()->hasVerifiedEmail() || request()->routeIs('verification.notice'))
                <div class="flash flash-warning">
                    Vérifiez votre adresse email pour créer des évènements, vous inscrire et commenter.
                    <form method="POST" action="{{ route('verification.send') }}" style="display:inline">
                        @csrf
                        <button type="submit">Renvoyer le lien</button>
                    </form>
                </div>
            @endunless
        @endauth

        @if (session('status'))
            <div class="flash flash-status">{{ session('status') }}</div>
        @endif

        @error('registration')
            <div class="flash flash-error">{{ $message }}</div>
        @enderror

        @error('series')
            <div class="flash flash-error">{{ $message }}</div>
        @enderror

        {{ $slot }}
    </main>
</body>
</html>
