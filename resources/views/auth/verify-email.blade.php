<x-layout>
    <x-slot:title>Vérifiez votre adresse email</x-slot:title>

    <h1>Vérifiez votre adresse email</h1>

    <div class="card">
        <p>
            Un lien de vérification a été envoyé à <strong>{{ auth()->user()->email }}</strong>.
            Cliquez dessus pour pouvoir créer des évènements, vous inscrire et commenter.
        </p>

        <p>Vous n'avez rien reçu ?</p>

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit">Renvoyer le lien de vérification</button>
        </form>
    </div>
</x-layout>
