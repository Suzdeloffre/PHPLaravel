<x-layout>
    <x-slot:title>Supprimer mon compte — Rencontres jeux</x-slot:title>

    <h1>Supprimer mon compte</h1>

    <p>Cette action est définitive. Voici ce qui va se passer :</p>
    <ul>
        <li>{{ $eventsCount }} {{ $eventsCount > 1 ? 'évènements à venir seront annulés' : 'évènement à venir sera annulé' }} ;</li>
        <li>{{ $participantsCount }} {{ $participantsCount > 1 ? 'personnes inscrites seront prévenues' : 'personne inscrite sera prévenue' }} ;</li>
        <li>{{ $registrationsCount }} {{ $registrationsCount > 1 ? 'inscriptions seront supprimées' : 'inscription sera supprimée' }} ;</li>
        <li>votre profil sera anonymisé : vos commentaires resteront visibles sous le nom « Utilisateur supprimé ».</li>
    </ul>

    <form method="POST" action="{{ route('profile.destroy') }}">
        @csrf
        @method('DELETE')

        <p>
            <label for="password">Mot de passe, pour confirmer</label><br>
            <input type="password" id="password" name="password" required autocomplete="current-password">
            <x-form-error field="password" />
        </p>

        <p>
            <button type="submit">Supprimer définitivement mon compte</button>
            <a href="{{ route('profile.edit') }}">Annuler</a>
        </p>
    </form>
</x-layout>
