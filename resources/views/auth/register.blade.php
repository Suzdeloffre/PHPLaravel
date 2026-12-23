<x-layout>
    <x-slot:title>Inscription</x-slot:title>

    <h1>Inscription</h1>

    <form method="POST" action="{{ route('register.store') }}" class="card">
        @csrf

        <p>
            <label for="name">Pseudo</label><br>
            <input type="text" id="name" name="name" value="{{ old('name') }}" maxlength="50" required autofocus>
            <x-form-error field="name" />
        </p>

        <p>
            <label for="email">Adresse email</label><br>
            <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="255" required>
            <x-form-error field="email" />
        </p>

        <p>
            <label for="city">Ville (facultatif)</label><br>
            <input type="text" id="city" name="city" value="{{ old('city') }}" maxlength="100">
            <x-form-error field="city" />
        </p>

        <p>
            <label for="password">Mot de passe (8 caractères minimum)</label><br>
            <input type="password" id="password" name="password" minlength="8" required>
            <x-form-error field="password" />
        </p>

        <p>
            <label for="password_confirmation">Confirmer le mot de passe</label><br>
            <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" required>
        </p>

        <button type="submit">Créer mon compte</button>
    </form>

    <p>Déjà inscrit ? <a href="{{ route('login') }}">Se connecter</a></p>
</x-layout>
