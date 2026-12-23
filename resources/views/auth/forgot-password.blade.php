<x-layout>
    <x-slot:title>Mot de passe oublié</x-slot:title>

    <h1>Mot de passe oublié</h1>

    <p>Indiquez votre adresse email : si un compte y est associé, vous recevrez un lien pour choisir un nouveau mot de passe.</p>

    <form method="POST" action="{{ route('password.email') }}" class="card">
        @csrf

        <p>
            <label for="email">Adresse email</label><br>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
            <x-form-error field="email" />
        </p>

        <button type="submit">Envoyer le lien</button>
    </form>

    <p><a href="{{ route('login') }}">Retour à la connexion</a></p>
</x-layout>
