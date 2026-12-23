<x-layout>
    <x-slot:title>Nouveau mot de passe</x-slot:title>

    <h1>Choisir un nouveau mot de passe</h1>

    <form method="POST" action="{{ route('password.update') }}" class="card">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <p>
            <label for="email">Adresse email</label><br>
            <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required>
            <x-form-error field="email" />
        </p>

        <p>
            <label for="password">Nouveau mot de passe (8 caractères minimum)</label><br>
            <input type="password" id="password" name="password" minlength="8" required autofocus>
            <x-form-error field="password" />
        </p>

        <p>
            <label for="password_confirmation">Confirmer le mot de passe</label><br>
            <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" required>
        </p>

        <button type="submit">Enregistrer</button>
    </form>
</x-layout>
