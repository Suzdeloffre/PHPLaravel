<x-layout>
    <x-slot:title>Mon profil — Rencontres jeux</x-slot:title>

    <h1>Mon profil</h1>

    <form method="POST" action="{{ route('profile.update') }}">
        @csrf
        @method('PATCH')

        <p>
            <label for="name">Nom</label><br>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="50">
            <x-form-error field="name" />
        </p>

        <p>
            <label for="email">Adresse email</label><br>
            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required>
            <x-form-error field="email" />
            <small>Si vous changez d'adresse, un nouveau lien de vérification vous sera envoyé.</small>
        </p>

        <p>
            <label for="city">Ville (facultatif)</label><br>
            <input type="text" id="city" name="city" value="{{ old('city', $user->city) }}" maxlength="100">
            <x-form-error field="city" />
        </p>

        <fieldset>
            <legend>Changer de mot de passe (facultatif)</legend>

            <p>
                <label for="current_password">Mot de passe actuel</label><br>
                <input type="password" id="current_password" name="current_password" autocomplete="current-password">
                <x-form-error field="current_password" />
            </p>

            <p>
                <label for="password">Nouveau mot de passe</label><br>
                <input type="password" id="password" name="password" autocomplete="new-password">
                <x-form-error field="password" />
            </p>

            <p>
                <label for="password_confirmation">Confirmer le nouveau mot de passe</label><br>
                <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
            </p>
        </fieldset>

        <p><button type="submit">Enregistrer</button></p>
    </form>

    <h2>Supprimer mon compte</h2>
    <p>Vos évènements à venir seront annulés, vos inscriptions supprimées et votre profil anonymisé.</p>
    <p><a href="{{ route('profile.delete') }}">Supprimer mon compte…</a></p>
</x-layout>
