<x-layout>
    <x-slot:title>Connexion</x-slot:title>

    <h1>Connexion</h1>

    <form method="POST" action="{{ route('login.store') }}" class="card">
        @csrf

        <p>
            <label for="email">Adresse email</label><br>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
            <x-form-error field="email" />
        </p>

        <p>
            <label for="password">Mot de passe</label><br>
            <input type="password" id="password" name="password" required>
            <x-form-error field="password" />
        </p>

        <p>
            <label>
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                Se souvenir de moi
            </label>
        </p>

        <button type="submit">Se connecter</button>
    </form>

    <p><a href="{{ route('password.request') }}">Mot de passe oublié ?</a></p>
    <p>Pas encore de compte ? <a href="{{ route('register') }}">S'inscrire</a></p>
</x-layout>
