# Plateforme de rencontres autour des jeux de société et de D&D (Laravel)

Site web qui met en relation des joueurs de jeux de société et de jeux de rôle : un hôte publie un évènement, des joueurs s'y inscrivent, puis l'hôte organise la rencontre.

> **Statut : en cours.** Le cahier des charges est publié ; le code sera ajouté au fil du projet.

## Contexte

- Projet universitaire de **BUT 3 Informatique** (IUT Nord Franche-Comté), module PHP / Laravel, décembre 2026.
- Travail en trinôme.
- Spécifications complètes : [`Projet Laravel sujet et fonctionnalités-1.pdf`](Projet%20Laravel%20sujet%20et%20fonctionnalit%C3%A9s-1.pdf).

## Utilisateurs

| Profil | Droits |
|---|---|
| Visiteur | Consulter le catalogue, rechercher, créer un compte, se connecter |
| Utilisateur connecté | Créer un évènement, s'inscrire, commenter, consulter ses évènements, ses inscriptions et son historique |
| Hôte | Modifier, annuler ou supprimer son évènement, gérer les inscrits |

L'adresse exacte et la liste des participants ne sont visibles que par l'hôte et les inscrits acceptés.

## Types d'évènements

- **Partie ponctuelle** : une seule date.
- **Campagne avec engagement** : plusieurs séances (par exemple une aventure D&D) ; l'inscription vaut pour toutes les séances.
- **Rencontre régulière sans engagement** : l'inscription sert à estimer la fréquentation.
- **Salon ou grand évènement** : information seulement, sans inscription sur le site.

## Fonctionnalités principales

- **Comptes** : inscription, connexion, profil (dont la ville) ; à la suppression d'un compte, ses inscriptions sont supprimées, ses évènements à venir annulés et son profil anonymisé.
- **Évènements** : création (jeu, type, ville, adresse, dates, nombre minimum et maximum de joueurs, mode d'acceptation), modification ; suppression seulement sans inscrit, sinon passage au statut « annulé ».
- **Recherche** : catalogue paginé, recherche par nom, filtres par jeu, type, ville et date ; évènements de la ville de l'utilisateur proposés en premier.
- **Inscriptions** : acceptation automatique ou validation par l'hôte ; fermeture quand le maximum est atteint, la date passée ou sur décision de l'hôte ; règles de désinscription propres aux campagnes ; alerte si le minimum de joueurs n'est pas atteint.
- **Suivi** : pages « Mes évènements » et « Mes inscriptions », historique, commentaires sur chaque évènement.

Fonctionnalités complémentaires prévues ensuite : répartition des tâches entre inscrits, amis, discussion de groupe par évènement, messagerie, suggestions, carte des évènements.

## Choix techniques

- Laravel, vues Blade, base de données MySQL.
- Tables créées par migrations, données d'essai par factories et seeders.
- Modèles Eloquent : `User`, `Event`, `EventSession`, `Game`, `Registration`, `Comment`.
- Authentification Laravel, droits contrôlés par des Gates, validation des formulaires et protection CSRF.

## Installation (une fois le code publié)

```bash
composer install
cp .env.example .env && php artisan key:generate
# renseigner la connexion MySQL dans .env
php artisan migrate --seed
php artisan serve
```

## Auteurs

Projet en trinôme, dont **Suzanne Deloffre** (Suzdeloffre).
