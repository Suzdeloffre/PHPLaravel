# Plateforme de rencontres autour des jeux de société et de D&D (Laravel)

Site web qui met en relation des joueurs de jeux de société et de jeux de rôle : un hôte publie un évènement, des joueurs s'y inscrivent, puis l'hôte organise la rencontre.

> **Statut : en cours.** La base de l'application, la **partie A** (comptes et mise en page) et la **partie B** (évènements, séances, séries, catalogue, accueil, jeux libres et administration) sont en place et testées ; seule la partie C (inscriptions et échanges) reste à coder (voir « Reste à faire »).

## Contexte

- Projet universitaire de **BUT 3 Informatique** (IUT Nord Franche-Comté), module PHP / Laravel, décembre 2026.
- Travail en trinôme.
- Spécifications complètes : [`Projet Laravel sujet et fonctionnalités-1.pdf`](Projet%20Laravel%20sujet%20et%20fonctionnalit%C3%A9s-1.pdf).
- Choix d'implémentation : `choix.pdf`, puis **[`ARCHITECTURE.md`](ARCHITECTURE.md)**, qui est la référence (pour chaque problème : choix, solution et raison).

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
- **Inscriptions** : acceptation automatique ou validation par l'hôte ; fermeture quand le maximum est atteint, la date passée ou sur décision de l'hôte ; désinscription libre jusqu'à 2 jours avant la (première) séance, puis sur demande à l'hôte, pour tous les types ; alerte si le minimum de joueurs n'est pas atteint.
- **Suivi** : pages « Mes évènements » et « Mes inscriptions », historique, commentaires sur chaque évènement.

Fonctionnalités complémentaires prévues ensuite : répartition des tâches entre inscrits, amis, discussion de groupe par évènement, messagerie, suggestions, carte des évènements.

---

## Stack

| | |
|---|---|
| Framework | **Laravel 13**, sans starter kit, vues **Blade** |
| PHP | **8.3 minimum** (installé avec `php.new`, comme dans le cours, en 8.5) |
| Base de données | **MySQL / MariaDB**, moteur InnoDB |
| Authentification | manuelle (`Auth::attempt`), droits par **Gates** |
| Emails | par défaut `MAIL_MAILER=log` (emails écrits dans `storage/logs/laravel.log`) ; en option, **Mailpit** pour les lire dans une boîte de réception locale |
| Tests | PHPUnit (hors cours), sur une base MySQL séparée |

---

## Installation après le clone

### 1. Prérequis

- PHP 8.3 ou plus et Composer. Si `php -v` affiche une version inférieure, installez PHP 8.5 comme dans le cours :
  ```bash
  /bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
  ```
  Ensuite, **ouvrez un nouveau terminal** et vérifiez avec `php -v`.
- MySQL ou MariaDB démarré : `sudo systemctl start mariadb`.

### 2. Dépendances et configuration

```bash
git clone https://github.com/Suzdeloffre/PHPLaravel.git
cd PHPLaravel
composer install
cp .env.example .env
php artisan key:generate
```

### 3. Bases de données

Créez la base de développement, celle des tests et un utilisateur MySQL. Remplacez `VOTRE_MOT_DE_PASSE` par le mot de passe de votre choix. Si votre compte `root` a un mot de passe, ajoutez `-u root -p`.

```bash
sudo mariadb -e "CREATE DATABASE rencontres_jeux CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE rencontres_jeux_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'rencontres'@'localhost' IDENTIFIED BY 'VOTRE_MOT_DE_PASSE';
GRANT ALL ON rencontres_jeux.* TO 'rencontres'@'localhost';
GRANT ALL ON rencontres_jeux_test.* TO 'rencontres'@'localhost';
FLUSH PRIVILEGES;"
```

### 4. Fichier `.env`

Complétez ces lignes. `.env` est ignoré par Git : **ne le commitez jamais**.

```dotenv
DB_DATABASE=rencontres_jeux
DB_USERNAME=rencontres
DB_PASSWORD=VOTRE_MOT_DE_PASSE

ADMIN_EMAIL=admin@example.com      # compte d'administration dédié, créé par AdminSeeder
ADMIN_PASSWORD=choisissez-en-un
```

Le fuseau horaire (`Europe/Paris`) et la langue (`APP_LOCALE=fr`) sont déjà réglés.

### 5. Tables et données de démonstration

```bash
php artisan migrate:fresh --seed
```

Cette commande remet aussi la base à zéro : relancez-la avant chaque démonstration.

### 6. Lancer le site et les tests

```bash
php artisan serve          # http://127.0.0.1:8000
php artisan test           # utilise la base rencontres_jeux_test, jamais la base de développement
```

### Lire les emails (mot de passe oublié)

- **Par défaut (`MAIL_MAILER=log`)** : rien n'est envoyé. Pour afficher le dernier lien, propre (sans `&amp;`) :
  ```bash
  grep -o 'http://127.0.0.1:8000/[^" <)]*' storage/logs/laravel.log | grep -v '&amp;' | tail -1
  ```
  Adaptez le port si vous lancez le serveur avec `--port`.
- **Option Mailpit** : une fausse boîte mail locale, avec des liens cliquables. Rien ne quitte la machine.
  1. Installation (une fois) : `sudo bash < <(curl -sL https://raw.githubusercontent.com/axllent/mailpit/develop/install.sh)`
  2. Lancement, dans un terminal à part : `mailpit`
  3. Dans `.env` : `MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`
  4. Boîte de réception : http://localhost:8025

### Comptes de démonstration

| Email | Mot de passe | Rôle |
|---|---|---|
| `hote@example.com` | `password` | hôte de plusieurs évènements |
| `joueur@example.com` | `password` | inscrit à plusieurs évènements |
| `nouveau@example.com` | `password` | aucun lien, pour tester l'inscription |
| `ADMIN_EMAIL` du `.env` | `ADMIN_PASSWORD` du `.env` | administration (demandes d'ajout de jeux) |

---

## Ce qui a été fait (base de l'application)

### Données
- **Migrations** : `users` (avec `city`, `is_admin`, `anonymized_at`), `games`, `game_requests`, `events`, `event_sessions`, `registrations` (unique `event_id` + `user_id`) et `comments`.
- **Modèles** `User`, `Game`, `GameRequest`, `Event`, `EventSession`, `Registration` et `Comment`, avec :
  - les constantes de classe (types, statuts, modes, fréquences, `FREE_WITHDRAWAL_DAYS = 2`, `MAX_OCCURRENCES = 52`) ;
  - les relations et `$fillable` ;
  - les **règles métier dans `Event`** : `isPast()`, `isFull()`, `isBelowMinimum()`, `registrationsOpen()`, `canRegister()`, `allowsFreeWithdrawal()`, `hasActiveRegistrations()`, `isVisibleDetailsFor()`, `targetsFor()` (une date ou toute la série), `gameName()`, le scope `upcoming()` et la méthode statique `generateSeries()`.
- **Exception métier** `RegistrationException`.

### Droits
- **8 Gates** dans `AppServiceProvider` : `manage-event`, `delete-event`, `register-event`, `view-event-details`, `manage-registration`, `withdraw-registration`, `delete-comment` et `admin`.

### Routes et contrôleurs
- **39 routes nommées** dans `routes/web.php`, regroupées en public, `guest` et `auth`.
- **11 contrôleurs** créés : les contrôleurs des parties A et B sont implémentés (`HomeController`, `Auth\*`, `ProfileController`, `EventController` sauf `mine`, `EventSessionController`, `Admin\GameRequestController`), ainsi que 3 services dédiés dans `app/Services/` (`EventQueryBuilder`, `EventValidationRules`, `EventSeriesService`). Les méthodes de la partie C (`RegistrationController`, `CommentController`, `EventController@mine`) restent en 501 (`// TODO §x.y`).

### Vues
- Le layout `<x-layout>`, avec la navigation et les messages flash.
- Les composants `event-card`, `event-badges` et `form-error`, et la page `home`.

### Données de test
- **Factories** pour tous les modèles, avec des états (`campaign()`, `cancelled()`, `startingAt()`, `accepted()`…).
- **Seeders** :
  - `GameSeeder` : une vraie liste de jeux ;
  - `AdminSeeder` : le compte d'administration, lu dans `.env` ;
  - `DemoSeeder` : les comptes et les scénarios de démonstration (évènement complet, minimum non atteint, désinscription à J-1 et à J-10, évènement annulé, historique, série, salon, jeu libre avec demande d'ajout, acceptation manuelle, commentaires).

### Partie A : comptes (fait)
- **Inscription, connexion, déconnexion** (`Auth\RegisterController`, `Auth\SessionController`) : l'inscription connecte directement, session régénérée, « se souvenir de moi », un compte anonymisé ne peut plus se connecter.
- **Mot de passe oublié** (`Auth\PasswordResetController`) : même réponse que l'email existe ou non, jeton à usage unique.
- **Profil** (`ProfileController`) : nom, email, ville, changement de mot de passe avec le mot de passe actuel.
- **Suppression du compte** : page de confirmation avec le nombre d'évènements annulés et d'inscrits touchés, puis, dans une transaction, annulation des évènements à venir, suppression des inscriptions, anonymisation et déconnexion.
- **Traductions françaises** : `lang/fr/` (validation avec les noms de champs du projet, mots de passe, authentification, pagination) et `lang/fr.json` (email de réinitialisation).
- Vues `resources/views/auth/*` et `resources/views/profile/*`.

### Partie B : évènements (fait)
- **Accueil et catalogue** (`HomeController`, `EventController@index`, `EventQueryBuilder`) : 6 prochains évènements et salons à l'accueil ; catalogue paginé (12/page avec `withQueryString()`), annulés et passés masqués par défaut (`include_past` en option), recherche sur le titre et le nom du jeu (liste ou nom libre) avec groupement SQL sécurisé, filtres par jeu, type, ville et date, tri « ville de l'utilisateur en premier ».
- **CRUD et fiche détaillée** (`EventController@create/store/show/edit/update/toggleRegistrations`, `EventValidationRules`) : formulaire commun `_form.blade.php` sans JS obligatoire, salons sans champs d'inscription, type non modifiable, protection du `max_players` par rapport au nombre d'inscrits actifs, adresse et liste des participants derrière la Gate `view-event-details`, fermeture/réouverture manuelle des inscriptions.
- **Séances de campagne** (`EventSessionController`) : ajout, modification (refusée sur les séances passées) et suppression (refusée sur la dernière séance restante).
- **Séries de rencontres régulières** (`EventController@preview/store/update/cancel/destroy`, `EventSeriesService`) : aperçu avant création (`POST /events/preview`), création transactionnelle avec `series_id` partagé, modification/annulation/suppression sur `scope=one` ou `scope=series` (dates à venir non annulées uniquement), décalage de `shift_days` (-30 à +30 jours) avec contrôle atomique (ni passé ni collision), vérification atomique du maximum de joueurs, refus de suppression de série avec liste des dates ayant des inscrits actifs.
- **Annulation et suppression** (`EventController@cancel/destroy`) : suppression autorisée uniquement sans inscrit actif (`accepted` ou `withdrawal_requested`) ; annulation avec bannière d'avertissement sur la fiche.
- **Jeux libres et administration** (`Admin\GameRequestController`) : saisie d'un nom libre (`game_label`, mutuellement exclusif avec `game_id`), création unique d'une demande (`firstOrCreate`), page administrateur protégée par la Gate `admin` (compteur dans la navigation, validation avec correction ou rattachement à un jeu existant, refus sans altérer les évènements).
- **Intégration avec la partie A** : compteur de demandes de jeux en attente dans `<x-layout>`, affichage de `gameName()` et des salons dans `<x-event-card>`, redirections d'inscription/connexion/profil reliées au catalogue et à l'accueil.
- Vues `resources/views/events/*`, `resources/views/admin/game-requests/index.blade.php` et `resources/views/home.blade.php`.

### Tests (hors cours)
**117 tests, 455 assertions, tous réussis** (`php artisan test`).

| Fichier | Ce qu'il vérifie |
|---|---|
| `tests/Unit/GenerateSeriesTest` | calcul des dates d'une série |
| `tests/Feature/EventRulesTest` | règles métier de `Event` |
| `tests/Feature/GatesTest` | chaque Gate, et le refus pour un visiteur |
| `tests/Feature/SeederTest` | les seeders s'exécutent, le compte administrateur existe |
| `tests/Feature/RoutesTest` | accueil public ; redirection vers la connexion ; accès connecté à la création |
| `tests/Feature/AuthTest` | inscription, connexion, déconnexion, compte anonymisé refusé |
| `tests/Feature/PasswordResetTest` | envoi du lien, réponse identique pour un email inconnu, réinitialisation |
| `tests/Feature/ProfileTest` | modification du profil, mot de passe actuel exigé |
| `tests/Feature/AccountDeletionTest` | annulation des évènements à venir, inscriptions supprimées, anonymisation, déconnexion |
| `tests/Feature/TranslationTest` | messages de validation et noms de champs en français |
| `tests/Feature/EventAuthorizationTest` | middleware `auth` et Gates sur les actions de gestion d'évènements et séances |
| `tests/Feature/EventDeletionTest` | suppression refusée avec inscrit actif, autorisée sinon, annulation consultable |
| `tests/Feature/SeriesUpdateTest` | aperçu, création de série, `scope=one`/`series`, décalage de N jours, contrôles atomiques, annulation et suppression de série |
| `tests/Feature/CatalogueTest` | catalogue, recherche, piège du `OR`, filtres, tri par ville et accueil |
| `tests/Feature/GameRequestTest` | jeu libre, demande unique, Gate `admin`, validation/rattachement, refus, `AdminSeeder` |
| `tests/Feature/EventCrudAndSessionsTest` | salons, champs protégés, `max_players`, détails privés sur `show`, séances de campagne |
| `tests/Feature/PartABIntegrationTest` | intégration bout en bout entre partie A (comptes, profil, anonymisation, layout) et partie B (catalogue, fiches, admin) |

---

## Reste à faire

Les contrôleurs et leurs vues, selon la répartition du §11 d'`ARCHITECTURE.md` :

- ~~**A : comptes et mise en page.**~~ Fait (voir ci-dessus).
- ~~**B : évènements.**~~ Fait (voir ci-dessus).
- **C : inscriptions et échanges.**
  - inscription (transaction et verrou) et désinscription ;
  - gestion des inscrits par l'hôte ;
  - commentaires ;
  - « Mes évènements » et « Mes inscriptions ».

Chaque membre écrit les tests de sa partie (§13.4). Avant chaque fusion, on lance `php artisan migrate:fresh --seed` et `php artisan test`.

---

## Auteurs

Trinôme : **Suzanne Deloffre** (Suzdeloffre), **Thomas Millon** et **Aylan Haddouchi**.
