# Architecture du projet : plateforme de rencontres jeux de société et D&D

Ce document s'appuie sur les sources suivantes :

- le sujet (`Projet Laravel sujet et fonctionnalités-1.pdf`) ;
- les recommandations de `choix.pdf` ;
- le cours « Laravel 13 » et le « Laravel workshop » ;
- les cours PHP 8 et PHP orienté objet ;
- le TP3 `ecommerce`.

Pour chaque problème, il donne le choix d'implémentation, la solution concrète et la raison du choix. Quand un choix sort du cours, il le signale, avec l'argument à donner à l'oral.

> **Décisions tranchées par l'équipe** (11/12/2026)
> 1. Authentification **manuelle, sans starter kit**, et tout le site en **Blade**.
> 2. Suppression de compte : la ligne `users` est **anonymisée**, pas supprimée.
> 3. Suppression d'un évènement : seules les inscriptions **actives** la bloquent.
> 4. « Premier arrivé, premier servi » : **transaction et `lockForUpdate()`**.
>
> **Décisions de la relecture** (22/12/2026)
> 5. **Routes nommées**, pas d'URL en dur.
> 6. **Pas de colonne `info_url`** : le lien d'un salon reste dans la description, non cliquable.
> 7. Recherche par nom : **titre ou nom du jeu**.
> 8. Jeu absent de la liste : l'hôte **le note lui-même** et peut **demander son ajout** aux administrateurs du site (§6.14).
> 9. **Mot de passe oublié et vérification d'email : à faire** (§6.2 bis).
> 10. Rencontres régulières : modifier ou annuler **une date seule ou toute la série** (§6.6).
> 11. L'hôte peut **supprimer un commentaire** (§6.11).
> 12. L'alerte « minimum non atteint » **reste affichée**. La réinscription après un refus est **interdite**.
> 13. **Le délai de 2 jours vaut pour tous les types** (pas seulement les campagnes).
> 14. Commenter sans être inscrit : **oui**.
> 15. `pending` **ne bloque pas** la suppression d'un évènement (modification du tableau §2.4).
> 16. **Tests automatisés : oui**, pour le développement (§13).
>
> **Décisions de la deuxième relecture**
> 17. Administration par un **compte dédié**, sans autre droit pour l'instant (§4.1).
> 18. « Toute la série » = **les dates à venir** seulement. Décalage possible de **N jours** sur toutes ces dates (§6.6).
> 19. Supprimer une série avec des inscrits sur les dates à venir : **refusé, avec un message d'erreur** qui les liste (§6.6).
> 20. Email vérifié exigé pour créer, s'inscrire, commenter et demander un jeu, **pas pour se connecter**.
> 21. Emails : **uniquement `MAIL_MAILER=log` pour l'instant**, développement et soutenance compris. Des **emails d'information** (annulation, modification), envoyés seulement aux utilisateurs qui l'acceptent, sont une fonctionnalité possible pour plus tard (§10, point 7).

---

## Sommaire

0. [Stack et conventions générales](#0-stack-et-conventions-générales)
1. [Arborescence des fichiers](#1-arborescence-des-fichiers)
2. [Modèle de données (migrations)](#2-modèle-de-données-migrations)
3. [Modèles Eloquent et règles métier](#3-modèles-eloquent-et-règles-métier)
4. [Droits d'accès (Gates et middleware)](#4-droits-daccès-gates-et-middleware)
5. [Routes](#5-routes)
6. [Contrôleurs, problème par problème](#6-contrôleurs-problème-par-problème)
7. [Vues Blade](#7-vues-blade)
8. [Factories et seeders](#8-factories-et-seeders)
9. [Sécurité : récapitulatif pour l'oral](#9-sécurité--récapitulatif-pour-loral)
10. [Fonctionnalités complémentaires](#10-fonctionnalités-complémentaires)
11. [Organisation à trois et Git](#11-organisation-à-trois-et-git)
12. [Décisions et points encore ouverts](#12-décisions-et-points-encore-ouverts)
13. [Tests automatisés](#13-tests-automatisés)

---

## 0. Stack et conventions générales

### 0.1 Version de Laravel et installation

- **Problème.** Le TP3 tourne sous Laravel 12 avec le kit Vue/Inertia. Le cours porte sur Laravel 13 et demande « no starter kit, Blade ».
- **Choix.** Un nouveau projet **Laravel 13**, créé avec `laravel new`, en choisissant **« None »** comme starter kit. Base **MySQL**.
- **Solution.**
  ```bash
  laravel new rencontres-jeux      # Starter kit : None ; base : MySQL
  # .env : DB_CONNECTION=mysql, DB_DATABASE=rencontres_jeux, …
  php artisan migrate:fresh --seed
  composer run dev
  ```
- **Pourquoi.**
  - Le sujet impose « Backend Laravel, vues Blade, MySQL ». Le cours impose MySQL (« only a MySQL database will be used »).
  - Un seul moteur d'affichage (Blade) évite le mélange Blade + Vue du TP3. Ce mélange était difficile à expliquer : CSS dupliqué, navigation recopiée dans 4 vues.

### 0.2 Fuseau horaire et langue

- **Problème.** La règle « désinscription libre jusqu'à 2 jours avant » compare `now()` à une date stockée. En UTC, les heures affichées sont décalées d'une ou deux heures.
- **Choix et solution.**
  - Dans `config/app.php`, mettre `'timezone' => 'Europe/Paris'`. Vérifier d'abord si la clé lit une variable `APP_TIMEZONE` ; si oui, la renseigner dans `.env`.
  - Dans `.env`, mettre `APP_LOCALE=fr`.
- **Pourquoi.** Toutes les comparaisons de dates du projet (passé, clôture, délai de 2 jours) en dépendent.
- **Messages de validation en français.** Laravel ne fournit que l'anglais. Deux techniques existent, et on **combine** les deux.

  | | Fichier `lang/fr/validation.php` | Tableau en 3ᵉ argument de `validate($rules, $messages, $attributes)` |
  |---|---|---|
  | Portée | **tout le site**, toutes les règles | **un seul appel** de `validate()` |
  | Règles couvertes | toutes celles qu'on traduit une fois (`required`, `email`, `min`…) | seulement les couples `champ.règle` listés ; les autres restent en anglais |
  | Noms de champs | tableau `attributes` global (`'max_players' => 'nombre maximum de joueurs'`) | 3ᵉ argument `$attributes`, par formulaire |
  | Duplication | aucune | à répéter dans chaque contrôleur |
  | Intérêt propre | cohérence, zéro effort par formulaire | **message métier précis là où la règle est écrite** : `'max_players.min' => 'Vous avez déjà :min inscrits, le maximum ne peut pas être plus bas.'` |

  - **Choix.**
    - `lang/fr/validation.php` traduit tous les messages génériques une fois. On le crée avec `php artisan lang:publish`, puis on copie `en` en `fr`.
    - Le 3ᵉ argument est réservé aux **messages métier**, ceux qui expliquent une règle du sujet et n'ont de sens que dans ce formulaire.
  - **Pourquoi.** Le fichier seul donne des messages corrects mais génériques (« Le champ max players doit être au moins 4 »). Le 3ᵉ argument seul oblige à tout réécrire partout et laisse passer de l'anglais dès qu'on oublie une règle.

### 0.3 Conventions de code reprises du cours

| Convention | Source | Application |
|---|---|---|
| Modèle singulier PascalCase, table au pluriel | cours Laravel | `Event` / `events`, `EventSession` / `event_sessions` |
| `<Model>Controller` | cours Laravel | `EventController`, `RegistrationController`… |
| Vues `ressource.action` | cours, workshop | `view('events.show', …)` |
| Gates en kebab-case `action-ressource` | cours p.47-50, workshop p.6 | `manage-event`, `register-event` |
| Layout en **composant** `<x-layout>`, pas `@extends` | cours (« must be a single Blade component ») | `resources/views/components/layout.blade.php` |
| Validation inline avec `$request->validate()` | cours, workshop | pas de FormRequest |
| `$fillable` dans chaque modèle | workshop | contre le mass assignment |
| Route model binding `Event $event` | cours, workshop | partout |
| Clés étrangères `foreignIdFor()->constrained()` | cours p.31 | voir §2 |
| Constantes de classe pour les valeurs fixes | cours POO p.11 | `Event::TYPE_CAMPAIGN`… |
| Types de retour (`: View`, `: RedirectResponse`) | cours Laravel, PHP 8 p.13 | dans tous les contrôleurs |
| Artisan pour générer les fichiers | cours | `make:model -mf`, `make:controller`, `make:seeder` |

---

## 1. Arborescence des fichiers

Seuls les fichiers écrits par l'équipe figurent ici ; le reste est le squelette Laravel.

```
app/
├── Exceptions/
│   └── RegistrationException.php        # exception métier (cours POO p.18-19)
├── Http/Controllers/
│   ├── Controller.php                   # (fourni)
│   ├── HomeController.php               # page d'accueil
│   ├── Auth/
│   │   ├── RegisterController.php       # inscription au site (create, store)
│   │   ├── SessionController.php        # connexion / déconnexion (create, store, destroy)
│   │   ├── PasswordResetController.php  # mot de passe oublié : demande du lien, formulaire de réinitialisation
│   │   └── EmailVerificationController.php # page « vérifiez votre email », lien signé, renvoi du mail
│   ├── ProfileController.php            # modifier le profil, page de confirmation, suppression
│   ├── EventController.php              # CRUD évènements + catalogue + annuler + clôturer + « mes évènements »
│   ├── EventSessionController.php       # ajout / modif / suppression des séances d'une campagne
│   ├── RegistrationController.php       # s'inscrire, se désinscrire, accepter, refuser, retirer, « mes inscriptions »
│   ├── CommentController.php            # publier / supprimer un commentaire
│   └── Admin/
│       └── GameRequestController.php    # demandes d'ajout de jeux : liste, accepter, refuser (administrateurs)
├── Models/
│   ├── User.php                         # implements MustVerifyEmail
│   ├── Game.php
│   ├── GameRequest.php                  # demande d'ajout d'un jeu à la liste
│   ├── Event.php                        # règles métier : isPast(), isFull(), canRegister()… + generateSeries()
│   ├── EventSession.php
│   ├── Registration.php
│   └── Comment.php
└── Providers/
    └── AppServiceProvider.php           # Gate::define(...) dans boot()

database/
├── migrations/
│   ├── 0001_01_01_000000_create_users_table.php    # (fourni, modifié : city, is_admin, anonymized_at)
│   ├── xxxx_create_games_table.php
│   ├── xxxx_create_game_requests_table.php
│   ├── xxxx_create_events_table.php
│   ├── xxxx_create_event_sessions_table.php
│   ├── xxxx_create_registrations_table.php
│   └── xxxx_create_comments_table.php
├── factories/
│   ├── UserFactory.php  GameFactory.php  EventFactory.php
│   ├── EventSessionFactory.php  RegistrationFactory.php  CommentFactory.php
└── seeders/
    ├── DatabaseSeeder.php               # orchestre, dans l'ordre
    ├── GameSeeder.php                   # liste réelle de jeux (D&D 5e, Catan, Dixit…)
    ├── AdminSeeder.php                  # compte d'administration dédié (identifiants lus dans .env)
    └── DemoSeeder.php                   # scénarios de démo pour l'oral (voir §8)

resources/views/
├── components/
│   ├── layout.blade.php                 # <html>, navigation, messages flash, {{ $slot }}
│   ├── event-card.blade.php             # carte d'un évènement dans les listes
│   ├── event-badges.blade.php           # badges : Annulé, Complet, Passé, Minimum non atteint, Inscriptions closes
│   └── form-error.blade.php             # @error(...) réutilisable
├── home.blade.php
├── auth/
│   ├── register.blade.php
│   ├── login.blade.php
│   ├── forgot-password.blade.php        # saisie de l'email
│   ├── reset-password.blade.php         # nouveau mot de passe (lien reçu par mail)
│   └── verify-email.blade.php           # « un lien vous a été envoyé » + bouton « renvoyer »
├── admin/
│   └── game-requests/index.blade.php    # demandes d'ajout de jeux en attente
├── profile/
│   ├── edit.blade.php
│   └── delete.blade.php                 # page de confirmation (compteurs d'impact)
├── events/
│   ├── index.blade.php                  # catalogue + formulaire de filtres
│   ├── show.blade.php                   # détail, adresse/participants (si autorisé), commentaires, gestion des inscrits (hôte)
│   ├── create.blade.php
│   ├── edit.blade.php                   # + section « Séances » pour une campagne
│   ├── _form.blade.php                  # champs communs create/edit (@include)
│   └── mine.blade.php                   # « Mes évènements » (à venir / historique)
└── registrations/
    └── index.blade.php                  # « Mes inscriptions » (à venir / historique, bannières d'annulation)

routes/web.php                           # toutes les routes (voir §5)
lang/fr/validation.php                   # messages de validation génériques en français (§0.2)
lang/fr/passwords.php                    # messages du mot de passe oublié (« lien envoyé »…)

tests/
├── Unit/GenerateSeriesTest.php          # calcul des dates de série, sans base
└── Feature/…                            # un fichier par règle métier (voir §13)
```

**Pourquoi cette découpe.**

- **Un contrôleur par ressource**, conformément au cours.
- **Les actions qui ne sont pas du CRUD** (annuler, clôturer, accepter, refuser) sont des méthodes supplémentaires du contrôleur de leur ressource. C'est plus simple que des contrôleurs à action unique, que le cours ne montre pas.
- **Les règles métier sont dans les modèles**, pas dans les contrôleurs. On peut ainsi expliquer chaque méthode isolément à l'oral et la tester dans Tinker (cours p.30).
- **`_form.blade.php`** évite de dupliquer les champs entre create et edit. C'était un défaut du TP3.
- **Les composants Blade** (`event-card`, `event-badges`) servent dans 4 vues : catalogue, accueil, « Mes évènements » et « Mes inscriptions ».

---

## 2. Modèle de données (migrations)

### 2.1 Schéma

```
users            id, name, email (unique), email_verified_at (nullable, fourni), password,
                 city (nullable), is_admin (bool, default false), anonymized_at (nullable),
                 remember_token, timestamps
password_reset_tokens   (fournie par la migration de base : email, token, created_at)

games            id, name (unique), timestamps

game_requests    id, user_id → users, name, status ('pending' | 'approved' | 'rejected'), timestamps

events           id, user_id → users, game_id → games (nullable), game_label (nullable),
                 series_id (nullable, index), title, description (text), type, city (index),
                 address (nullable), acceptance_mode (nullable), min_players (nullable),
                 max_players (nullable), status (default 'open'), registrations_closed (bool, default false),
                 timestamps

event_sessions   id, event_id → events, starts_at (datetime, index), ends_at (datetime, nullable), timestamps

registrations    id, event_id → events, user_id → users, status, timestamps,
                 UNIQUE(event_id, user_id)

comments         id, event_id → events, user_id → users, body (text), timestamps
```

### 2.2 Problème : représenter les quatre types d'évènements

- **Choix.** Une seule table `events` avec une colonne `type`, plus une table `event_sessions` qui contient **une ligne par date**.
  - Partie ponctuelle : 1 séance.
  - Campagne : N séances, et une seule inscription qui vaut pour toutes.
  - Rencontre régulière : la case « créer toute la série » génère **N évènements distincts**, d'une séance chacun, qui partagent le même `series_id` (voir §6.6).
  - Salon : 1 séance (ou plusieurs jours), pas d'inscription. `acceptance_mode`, `min_players` et `max_players` restent à `null`.
- **Pourquoi.**
  - Il n'y a pas de règle de récurrence à stocker : on stocke les dates elles-mêmes.
  - Une rencontre régulière découpée en évènements séparés permet de s'inscrire **date par date**. Cela correspond à « sans engagement » et donne le compteur « combien viennent ce lundi » sans code supplémentaire (choix.pdf §1).
  - La logique de maximum et de verrou est la même pour tous les types.
- **Pourquoi `series_id` est une colonne et non une table.** Il ne sert qu'à regrouper les évènements d'une série, par exemple pour afficher « autres dates de cette série ». Une valeur `Str::uuid()` partagée suffit.

### 2.3 Problème : les valeurs fixes (type, statut, mode)

- **Choix.** Des **constantes de classe** dans les modèles, et la règle de validation `in:`. Les colonnes sont des `string`, pas des `enum` MySQL.
  ```php
  class Event extends Model
  {
      public const TYPE_ONE_SHOT   = 'one_shot';
      public const TYPE_CAMPAIGN   = 'campaign';
      public const TYPE_REGULAR    = 'regular';
      public const TYPE_CONVENTION = 'convention';
      public const TYPES = [
          self::TYPE_ONE_SHOT   => 'Partie ponctuelle',
          self::TYPE_CAMPAIGN   => 'Campagne',
          self::TYPE_REGULAR    => 'Rencontre régulière',
          self::TYPE_CONVENTION => 'Salon / grand évènement',
      ];

      public const MODE_AUTO   = 'auto';
      public const MODE_MANUAL = 'manual';

      public const STATUS_OPEN      = 'open';
      public const STATUS_CANCELLED = 'cancelled';
  }
  ```
  Le tableau `TYPES` sert trois fois : pour la validation (`Rule::in(array_keys(Event::TYPES))`), pour les `<select>` et pour l'affichage du libellé.
- **Pourquoi.**
  - Les constantes de classe sont au programme (cours POO p.11-12). Les enums PHP n'y sont pas.
  - Une colonne `enum` MySQL compliquerait les migrations si un statut change.

### 2.4 Problème : les statuts d'inscription

| Constante | Valeur | Compte pour le max ? | Active (bloque la suppression) ? |
|---|---|---|---|
| `STATUS_PENDING` | `pending` (en attente) | non | **non** |
| `STATUS_ACCEPTED` | `accepted` (accepté) | **oui** | **oui** |
| `STATUS_WITHDRAWAL_REQUESTED` | `withdrawal_requested` (désinscription demandée) | **oui** (toujours inscrit) | **oui** |
| `STATUS_REFUSED` | `refused` (refusé) | non | non |
| `STATUS_WITHDRAWN` | `withdrawn` (désinscrit ou retiré par l'hôte) | non | non |

```php
class Registration extends Model
{
    // Les inscrits « actifs » sont exactement ceux qui comptent pour le maximum.
    public const COUNTED_STATUSES = [self::STATUS_ACCEPTED, self::STATUS_WITHDRAWAL_REQUESTED];
    public const ACTIVE_STATUSES  = self::COUNTED_STATUSES;
}
```

- **Conséquence de « `pending` n'est pas actif ».** Un hôte en acceptation manuelle peut supprimer son évènement tant qu'il n'a **accepté** personne. Les demandes en attente disparaissent alors avec l'évènement (cascade). Personne n'a eu de place, donc personne n'est lésé ; il faut cependant savoir le dire à l'oral.
- **Pourquoi garder deux noms de constantes pour la même liste.** Les deux notions répondent à deux règles différentes du sujet (maximum et suppression). Si l'une change plus tard, on ne modifie qu'une ligne.

- **Pourquoi un vrai modèle et non une table pivot.** L'inscription porte un statut et des actions (accepter, refuser, retirer). Le cours ne détaille pas les pivots avec `withPivot`.
- **Pourquoi `withdrawal_requested`.** Ce statut remplace une messagerie pour la règle « l'inscrit envoie une demande à l'hôte, qui le retire lui-même » (campagne, moins de 2 jours avant).
- **Pourquoi `withdrawal_requested` compte dans le maximum.** La personne reste inscrite tant que l'hôte ne l'a pas retirée. Sinon, sa place serait libérée deux fois.

### 2.5 Problème : la contrainte unique et la réinscription

- **Problème.** La contrainte `UNIQUE(event_id, user_id)` bloque le double clic. Elle empêche aussi d'**insérer** une 2ᵉ ligne après une désinscription.
- **Choix.** On **réutilise la ligne existante** : `firstOrNew(['event_id' => …, 'user_id' => …])`, puis on change le statut.
  - `withdrawn` : la réinscription est autorisée (la ligne repasse en `pending` ou `accepted`).
  - `refused` : la réinscription est **interdite**, sinon un refus ne servirait à rien.
- **Pourquoi.** On garde l'historique d'une seule ligne par couple (évènement, utilisateur), et la contrainte base de données reste la garantie ultime contre les doublons.

### 2.6 Problème : les clés étrangères et la suppression

| FK | Règle | Pourquoi |
|---|---|---|
| `events.user_id` | `constrained()->cascadeOnDelete()` | Un utilisateur n'est jamais supprimé, il est anonymisé (§6.3). La cascade ne joue donc qu'en cas de `migrate:fresh` ou de suppression manuelle. |
| `events.game_id` | `nullable()->constrained()->nullOnDelete()` | Le jeu est facultatif. Supprimer un jeu ne doit pas supprimer des évènements. |
| `game_requests.user_id` | `cascadeOnDelete()` | Comme les autres : un utilisateur n'est jamais vraiment supprimé. |
| `event_sessions.event_id` | `cascadeOnDelete()` | Les séances n'existent pas sans leur évènement. |
| `registrations.event_id` | `cascadeOnDelete()` | Supprimer un évènement autorisé (sans inscrit actif) emporte les lignes `refused` et `withdrawn`. |
| `registrations.user_id` | `cascadeOnDelete()` | Cohérence. En pratique, les inscriptions sont supprimées explicitement à l'anonymisation. |
| `comments.*` | `cascadeOnDelete()` | Idem. |

Exemple dans le style du cours :

```php
Schema::create('registrations', function (Blueprint $table) {
    $table->id();
    $table->foreignIdFor(Event::class)->constrained()->cascadeOnDelete();
    $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
    $table->string('status');
    $table->timestamps();
    $table->unique(['event_id', 'user_id']);
});
```

> Le verrou du §6.8 suppose le moteur **InnoDB**, qui est celui par défaut de MySQL. À vérifier avec `SHOW TABLE STATUS`.

### 2.7 Problème : le lien vers plus d'informations (salons)

- **Problème.** Le sujet dit que la description d'un salon « peut contenir un lien ». Avec `{{ }}`, un lien collé dans la description s'affiche en texte brut. `{!! !!}` ouvrirait une faille XSS.
- **Choix (décision de l'équipe).** Pas de colonne supplémentaire. Le lien est écrit dans la description et s'affiche **en texte, non cliquable**. Le visiteur le copie.
- **Pourquoi.**
  - Le sujet dit « la description peut contenir un lien » : c'est respecté à la lettre.
  - On garde la règle simple « toujours `{{ }}` » (§7.2), sans exception à justifier.
- **À dire à l'oral si la question vient.** Rendre le lien cliquable sans risque demanderait soit une colonne dédiée validée par la règle `url`, soit d'extraire les URL du texte échappé. Les deux sont possibles plus tard, sans changer le reste.

### 2.8 Problème : statuts « passé », « complet », « clos », « minimum non atteint »

- **Choix.** Ces statuts sont **calculés, pas stockés**. Les seules colonnes d'état stockées sont `status` (open ou cancelled) et `registrations_closed` (fermeture manuelle par l'hôte).
- **Pourquoi.** Ces états dépendent du temps et des comptes. Les stocker exigerait une tâche planifiée (cron), qui n'est pas au cours, et créerait des incohérences (choix.pdf §2).

---

## 3. Modèles Eloquent et règles métier

### 3.1 Relations

```php
// User
public function hostedEvents(): HasMany   { return $this->hasMany(Event::class); }
public function registrations(): HasMany  { return $this->hasMany(Registration::class); }
public function comments(): HasMany       { return $this->hasMany(Comment::class); }
public function gameRequests(): HasMany   { return $this->hasMany(GameRequest::class); }
public function isAnonymized(): bool      { return $this->anonymized_at !== null; }

// Event
public function host(): BelongsTo         { return $this->belongsTo(User::class, 'user_id'); }
public function game(): BelongsTo         { return $this->belongsTo(Game::class); }
public function gameName(): ?string       { return $this->game?->name ?? $this->game_label; } // jeu de la liste, sinon nom libre
public function seriesSiblings(): HasMany // toutes les dates de la même série (elle-même comprise)
{
    return $this->hasMany(Event::class, 'series_id', 'series_id');
}
public function sessions(): HasMany       { return $this->hasMany(EventSession::class)->orderBy('starts_at'); }
public function registrations(): HasMany  { return $this->hasMany(Registration::class); }
public function comments(): HasMany       { return $this->hasMany(Comment::class)->latest(); }
public function participants(): BelongsToMany   // inscrits qui comptent, pour la liste visible
{
    return $this->belongsToMany(User::class, 'registrations')
        ->wherePivotIn('status', Registration::COUNTED_STATUSES);
}

// EventSession, Registration, Comment : belongsTo(Event), belongsTo(User)
// Game : hasMany(Event)
// GameRequest : belongsTo(User)
```

- **Pourquoi `host()` au lieu de `user()`.** Le code se lit mieux : `$event->host->name`. Le second argument `'user_id'` garde la convention de colonne.

### 3.2 Règles métier dans `Event`

Chaque règle du sujet correspond à une méthode qu'on peut nommer à l'oral.

| Règle du sujet | Méthode | Implémentation |
|---|---|---|
| Date de début (tri, délais) | `startsAt(): ?Carbon` | `sessions_min_starts_at` (si chargé par `withMin`) sinon `$this->sessions->first()?->starts_at` |
| Date de fin | `endsAt(): ?Carbon` | dernière séance : `ends_at ?? starts_at` |
| « Passé » (grisé) | `isPast(): bool` | `endsAt() < now()` |
| Annulé | `isCancelled(): bool` | `status === STATUS_CANCELLED` |
| Salon | `isConvention(): bool` | `type === TYPE_CONVENTION` |
| Nombre d'inscrits | `participantsCount(): int` | inscriptions aux statuts `COUNTED_STATUSES` (ou `withCount` pré-chargé) |
| Complet | `isFull(): bool` | `participantsCount() >= max_players` |
| Minimum non atteint | `isBelowMinimum(): bool` | `!isPast() && !isCancelled() && participantsCount() < min_players` |
| Inscriptions ouvertes | `registrationsOpen(): bool` | pas un salon, pas annulé, pas `registrations_closed`, pas complet, `now() < startsAt()` |
| Peut s'inscrire | `canRegister(User $u): bool` | `registrationsOpen()`, `$u` n'est pas l'hôte, et n'a **aucune ligne** pour cet évènement **sauf** une ligne `withdrawn` (une demande `pending` ou un refus empêchent de redemander) |
| Désinscription libre ? | `allowsFreeWithdrawal(): bool` | **tous les types** : `now() < startsAt()->copy()->subDays(self::FREE_WITHDRAWAL_DAYS)` (constante = 2) |
| Fait partie d'une série | `isInSeries(): bool` | `series_id !== null` |
| Suppression possible | `hasActiveRegistrations(): bool` | `registrations()->whereIn('status', Registration::ACTIVE_STATUSES)->exists()` |
| Voir adresse et participants | `isVisibleDetailsFor(?User $u): bool` | hôte ou inscription comptée |

**Points de détail à justifier :**

- **« Quand la date est passée ».** Pour une campagne, on prend la **première** séance : l'inscription engage pour toute la campagne, on ne rejoint pas en cours de route. L'évènement n'est « passé » (grisé) qu'après la **dernière** séance.
- **Inscriptions en attente quand c'est complet.** Le formulaire de demande est fermé dès que l'évènement est complet : on ne reçoit plus de demandes impossibles à accepter.
- **Performance (N+1).** Dans les listes, on pré-charge avec `with(['game', 'host'])`, `withMin('sessions', 'starts_at')` et `withCount([... as participants_count])`. Les méthodes ci-dessus utilisent la valeur pré-chargée si elle existe. Sans cela, chaque carte ferait 3 requêtes.

### 3.3 Génération de série : `Event::generateSeries()`

- **Choix.** Une **méthode statique** qui renvoie la liste des dates (`Carbon[]`) sans rien écrire en base. La création en base se fait dans le contrôleur.
  ```php
  public const FREQ_WEEKLY       = 'weekly';        // chaque semaine
  public const FREQ_BIWEEKLY     = 'biweekly';      // toutes les 2 semaines
  public const FREQ_MONTHLY_NTH  = 'monthly_nth';   // le Ne <jour> du mois, déduit de la 1ʳᵉ date (ex. 2ᵉ mardi)
  public const FREQ_MONTHLY_LAST = 'monthly_last';  // le dernier <jour> du mois
  public const MAX_OCCURRENCES   = 52;

  /** @return Carbon[] */
  public static function generateSeries(Carbon $first, Carbon $until, string $frequency): array
  ```
  - `weekly` et `biweekly` : `addWeek()` et `addWeeks(2)`.
  - `monthly_nth` : `$n = intdiv($first->day - 1, 7) + 1`, puis pour chaque mois `->nthOfMonth($n, $first->dayOfWeek)`. Si ce jour n'existe pas (un 5ᵉ mardi, par exemple), la méthode renvoie `false` et le mois est sauté.
  - `monthly_last` : `->lastOfMonth($first->dayOfWeek)`.
  - Dans tous les cas, l'heure de `$first` est recopiée (`setTimeFrom($first)`), et la boucle s'arrête à `$until` ou à `MAX_OCCURRENCES`.
- **Pourquoi.**
  - **Méthode statique** : notion du cours POO p.13.
  - **Méthode pure** (sans base de données) : on peut la tester dans Tinker et elle sert aussi à l'**aperçu** (§6.6).
  - **Liste fermée de fréquences** : pas de règle de récurrence libre à analyser.
  - **Plafond de 52** : personne ne peut générer des milliers de lignes.
- **À vérifier dans la doc Carbon :** `nthOfMonth` et `lastOfMonth(int $dayOfWeek)`. D'après choix.pdf, elles existent. La signature et le cas `false` sont à confirmer.

### 3.4 Exception métier

```php
// app/Exceptions/RegistrationException.php
class RegistrationException extends \Exception {}
```

- **Où elle est levée.** Dans la transaction d'inscription, quand l'évènement est complet ou fermé. Le contrôleur l'attrape et renvoie `back()->withErrors(['registration' => $e->getMessage()])`.
- **Pourquoi.**
  - L'exception personnalisée est au programme (cours POO p.18-19).
  - Lancer une exception dans `DB::transaction()` **annule automatiquement** la transaction : c'est ce qu'on veut.

---

## 4. Droits d'accès (Gates et middleware)

### 4.1 Gates (`AppServiceProvider::boot()`)

```php
Gate::define('manage-event', fn (User $user, Event $event) =>
    $user->id === $event->user_id && ! $event->isCancelled());

Gate::define('delete-event', fn (User $user, Event $event) =>
    $user->id === $event->user_id && ! $event->hasActiveRegistrations());

Gate::define('register-event', fn (User $user, Event $event) =>
    $event->canRegister($user));

Gate::define('view-event-details', fn (User $user, Event $event) =>   // adresse + liste des participants
    $event->isVisibleDetailsFor($user));

Gate::define('manage-registration', fn (User $user, Registration $registration) =>
    $user->id === $registration->event->user_id);

Gate::define('withdraw-registration', fn (User $user, Registration $registration) =>
    $user->id === $registration->user_id);

Gate::define('delete-comment', fn (User $user, Comment $comment) =>   // auteur ou hôte (modération)
    $user->id === $comment->user_id || $user->id === $comment->event->user_id);

Gate::define('admin', fn (User $user) => $user->is_admin);            // demandes d'ajout de jeux
```

- **Administrateurs.** Il en faut pour traiter les demandes d'ajout de jeux (§6.14). C'est le **seul** rôle du site : une colonne booléenne `users.is_admin` et une Gate `admin`.
  - **Compte dédié (décision de l'équipe).** L'administration se fait avec un compte **réservé à cet usage**, distinct des comptes de joueur de chacun. Personne ne passe son propre compte en administrateur.
  - **Création.** Le compte est créé par un seeder à part, `AdminSeeder`, qui lit `ADMIN_EMAIL` et `ADMIN_PASSWORD` dans `.env`. Le mot de passe n'est donc jamais écrit dans le dépôt ; `.env.example` contient les deux clés, vides.
    ```php
    User::updateOrCreate(
        ['email' => env('ADMIN_EMAIL')],
        ['name' => 'Administration', 'password' => env('ADMIN_PASSWORD'),
         'is_admin' => true, 'email_verified_at' => now()],
    );
    ```
    > `env()` ne doit être appelé que dans les fichiers de configuration une fois la configuration mise en cache. Pour respecter cette règle, on ajoute `'admin' => ['email' => env('ADMIN_EMAIL'), 'password' => env('ADMIN_PASSWORD')]` dans `config/app.php` et on lit `config('app.admin.email')` dans le seeder.
  - **Aucun formulaire** ne permet de devenir administrateur, et aucun écran ne permet d'en nommer un autre.
  - **Usage.** La navigation du compte administrateur met en avant « Demandes de jeux ». Rien ne l'empêche techniquement de créer un évènement, mais ce n'est pas son rôle. Une restriction n'apporterait qu'une Gate de plus à expliquer.
  - **Droits (décision de l'équipe : pour l'instant, rien d'autre).** L'administrateur ne traite que les demandes de jeux. Une modération globale (supprimer n'importe quel évènement ou commentaire) pourra venir plus tard : il suffira d'ajouter `|| $user->is_admin` dans les Gates concernées.
  - `is_admin` ne figure dans aucune règle de validation, donc jamais dans `$validated` : impossible de se l'attribuer en modifiant le formulaire de profil.
  - **Pourquoi une Gate et pas un middleware de rôle.** Le cours n'enseigne que les Gates, et le sujet les impose. Un administrateur n'a **aucun** autre droit : il ne peut pas modifier l'évènement d'un autre. On garde ainsi les autres Gates telles quelles.

- **Choix.** Uniquement des Gates. Dans les contrôleurs, on appelle `Gate::authorize(...)` ; dans les vues, `@can` / `@cannot`.
- **Pourquoi.**
  - Le cours et le workshop n'enseignent que les Gates, et le sujet les impose (« droits contrôlés par des Gates »).
  - Pas de colonne `role` : l'« hôte » n'est pas un rôle, c'est la propriété `events.user_id`, exactement le modèle « un vendeur ne modifie que ses produits » du workshop.
- **Visiteur non connecté.** Laravel refuse automatiquement une Gate dont le 1ᵉʳ paramètre est `User` (non nullable) quand personne n'est connecté. Un visiteur ne voit donc jamais l'adresse ni les participants, sans code supplémentaire.
- **`manage-event` interdit la modification d'un évènement annulé.** L'annulation est définitive. Rouvrir un évènement annulé surprendrait des inscrits qui ont déjà vu l'avertissement.
- **Pourquoi vérifier dans le contrôleur ET dans la vue.** `@can` cache le bouton, mais un lien masqué n'empêche pas d'ouvrir l'URL ou d'envoyer le formulaire à la main. Seul `Gate::authorize` protège vraiment ; le workshop insiste sur ce point.

### 4.2 Middleware `auth` et `guest`

- **Choix.** Les routes réservées aux utilisateurs connectés sont regroupées dans `Route::middleware('auth')->group(...)`. Les pages login et register sont dans `middleware('guest')`.
- **Pourquoi.**
  - Ce n'est pas dans les supports, mais c'est nécessaire. Sans `auth`, un visiteur qui ouvre `/events/create` obtient une page 403 au lieu d'être redirigé vers la connexion (c'était le comportement du TP3).
  - `guest` empêche un utilisateur connecté de revoir le formulaire de connexion.
- **Conséquence technique.** Le middleware `auth` redirige vers la route **nommée `login`**. C'est la raison principale pour laquelle on nomme les routes (§5.1).
- **Middleware `verified`.** Il s'ajoute à `auth` sur les routes qui **écrivent** au nom de l'utilisateur : créer un évènement, s'inscrire, commenter, demander l'ajout d'un jeu. Un compte non vérifié peut se connecter, consulter et modifier son profil, mais il est renvoyé vers la page « vérifiez votre email » dès qu'il veut agir.
  - **Pourquoi.** Sans vérification, n'importe qui peut créer des comptes jetables et remplir le catalogue. La consultation, elle, est déjà ouverte aux visiteurs : la bloquer n'apporterait rien.
  - `verified` redirige vers la route **nommée `verification.notice`** : encore une raison de nommer les routes.

---

## 5. Routes

### 5.1 Choix de style

- **Une route explicite par action**, avec la syntaxe `[Controller::class, 'méthode']`, comme dans le cours et le workshop. Pas de `Route::resource`, qui n'est pas au cours.
- **Routes nommées** (`->name('events.show')`), et `route('events.show', $event)` partout dans les vues et les redirections. Aucune URL en dur (décision de l'équipe).
  - Le cours écrit les URL en dur. On s'en écarte pour trois raisons :
    1. Laravel **exige** certains noms : `login` (middleware `auth`), `verification.notice` et `verification.verify` (vérification d'email), `password.reset` (lien du mail de réinitialisation) ;
    2. changer une URL ne casse aucun lien ;
    3. `route()` construit les paramètres correctement : pas de `'/events/'.$event->id` à concaténer.
  - Le TP3 nommait déjà ses routes.
- **Ordre.** `/events/create` est déclaré **avant** `/events/{event}`, sinon « create » est pris pour un identifiant (workshop p.10).
- **Verbes.** GET pour lire, POST pour créer, PATCH pour modifier (y compris annuler, accepter…), DELETE pour supprimer, selon la convention REST imposée par le cours.
- **Déconnexion en POST**, avec `@csrf`. En GET, un simple `<img src="/logout">` sur un site tiers pourrait déconnecter l'utilisateur.

### 5.2 Table des routes

| Verbe | URI | Contrôleur@méthode | Nom | Accès |
|---|---|---|---|---|
| GET | `/` | `HomeController@index` | `home` | tous |
| GET | `/events` | `EventController@index` | `events.index` | tous |
| GET | `/register` | `Auth\RegisterController@create` | `register` | guest |
| POST | `/register` | `Auth\RegisterController@store` | `register.store` | guest |
| GET | `/login` | `Auth\SessionController@create` | `login` | guest |
| POST | `/login` | `Auth\SessionController@store` | `login.store` | guest |
| GET | `/forgot-password` | `Auth\PasswordResetController@request` | `password.request` | guest |
| POST | `/forgot-password` | `Auth\PasswordResetController@email` | `password.email` | guest + `throttle:6,1` |
| GET | `/reset-password/{token}` | `Auth\PasswordResetController@edit` | `password.reset` | guest |
| POST | `/reset-password` | `Auth\PasswordResetController@update` | `password.update` | guest |
| POST | `/logout` | `Auth\SessionController@destroy` | `logout` | auth |
| GET | `/email/verify` | `Auth\EmailVerificationController@notice` | `verification.notice` | auth |
| GET | `/email/verify/{id}/{hash}` | `Auth\EmailVerificationController@verify` | `verification.verify` | auth + `signed` + `throttle:6,1` |
| POST | `/email/verification-notification` | `Auth\EmailVerificationController@send` | `verification.send` | auth + `throttle:6,1` |
| GET | `/profile` | `ProfileController@edit` | `profile.edit` | auth |
| PATCH | `/profile` | `ProfileController@update` | `profile.update` | auth |
| GET | `/profile/delete` | `ProfileController@confirmDelete` | `profile.delete` | auth |
| DELETE | `/profile` | `ProfileController@destroy` | `profile.destroy` | auth |
| GET | `/events/create` | `EventController@create` | `events.create` | auth |
| POST | `/events/preview` | `EventController@preview` | `events.preview` | auth |
| POST | `/events` | `EventController@store` | `events.store` | auth |
| GET | `/events/{event}` | `EventController@show` | `events.show` | tous |
| GET | `/events/{event}/edit` | `EventController@edit` | `events.edit` | auth + `manage-event` |
| PATCH | `/events/{event}` | `EventController@update` | `events.update` | auth + `manage-event` |
| DELETE | `/events/{event}` | `EventController@destroy` | `events.destroy` | auth + `delete-event` |
| PATCH | `/events/{event}/cancel` | `EventController@cancel` | `events.cancel` | auth + `manage-event` |
| PATCH | `/events/{event}/registrations-closed` | `EventController@toggleRegistrations` | `events.toggle-registrations` | auth + `manage-event` |
| POST | `/events/{event}/sessions` | `EventSessionController@store` | `sessions.store` | auth + `manage-event` |
| PATCH | `/sessions/{session}` | `EventSessionController@update` | `sessions.update` | auth + `manage-event` |
| DELETE | `/sessions/{session}` | `EventSessionController@destroy` | `sessions.destroy` | auth + `manage-event` |
| POST | `/events/{event}/registrations` | `RegistrationController@store` | `registrations.store` | auth + `register-event` |
| PATCH | `/registrations/{registration}/withdraw` | `RegistrationController@withdraw` | `registrations.withdraw` | auth + `withdraw-registration` |
| PATCH | `/registrations/{registration}/accept` | `RegistrationController@accept` | `registrations.accept` | auth + `manage-registration` |
| PATCH | `/registrations/{registration}/refuse` | `RegistrationController@refuse` | `registrations.refuse` | auth + `manage-registration` |
| PATCH | `/registrations/{registration}/remove` | `RegistrationController@remove` | `registrations.remove` | auth + `manage-registration` |
| POST | `/events/{event}/comments` | `CommentController@store` | `comments.store` | auth |
| DELETE | `/comments/{comment}` | `CommentController@destroy` | `comments.destroy` | auth + `delete-comment` |
| GET | `/me/events` | `EventController@mine` | `me.events` | auth |
| GET | `/me/registrations` | `RegistrationController@index` | `me.registrations` | auth |
| GET | `/admin/game-requests` | `Admin\GameRequestController@index` | `admin.game-requests.index` | auth + `admin` |
| PATCH | `/admin/game-requests/{gameRequest}/approve` | `Admin\GameRequestController@approve` | `admin.game-requests.approve` | auth + `admin` |
| PATCH | `/admin/game-requests/{gameRequest}/reject` | `Admin\GameRequestController@reject` | `admin.game-requests.reject` | auth + `admin` |

Toutes les routes `auth` qui écrivent (création d'évènement, inscription, commentaire) portent aussi le middleware **`verified`** (§4.2). Les routes de **série** n'existent pas à part : `update`, `cancel` et `destroy` reçoivent un champ `scope` (§6.6).

**Pourquoi ces choix d'URI :**

- **Imbrication « peu profonde ».** On crée sous le parent (`/events/{event}/registrations`), puis on agit sur l'enfant directement (`/registrations/{registration}/accept`). Le route model binding retrouve l'évènement via `$registration->event`, et on n'a pas à vérifier que les deux identifiants correspondent.
- **`cancel` et `destroy` sont deux routes distinctes** (choix.pdf §2), avec deux boutons dans la vue. Le contrôleur refuse `destroy` s'il reste des inscrits actifs.
- **`/me/...`** évite tout conflit avec `/events/{event}` : `/events/mine` serait capturé par `{event}` s'il était déclaré après.
- **Noms et URI imposés par Laravel** pour le mot de passe oublié et la vérification d'email : les notifications fournies construisent leurs liens avec `route('password.reset', …)` et `route('verification.verify', …)`. On garde donc les noms de la documentation.
- **`/admin/...`** regroupe les pages d'administration. La Gate `admin` est vérifiée dans **chaque** méthode du contrôleur (`Gate::authorize('admin')`), comme partout ailleurs.

### 5.3 Squelette de `routes/web.php`

```php
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/events', [EventController::class, 'index'])->name('events.index');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->name('login.store');
    // mot de passe oublié…
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    // vérification d'email, profil, /me/…, /admin/…
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/events/create', [EventController::class, 'create'])->name('events.create'); // AVANT {event}
    Route::post('/events/preview', [EventController::class, 'preview'])->name('events.preview');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
    // patch, delete, cancel, sessions, registrations, comments…
});

Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show'); // public, en dernier
```

> **Conflits Git.** Chaque membre ajoute ses routes dans **un bloc commenté qui lui est réservé**, à l'intérieur du groupe `auth`. Les fusions ne touchent alors pas les mêmes lignes (voir §11).

---

## 6. Contrôleurs, problème par problème

### 6.1 Inscription au site

- **Choix.** `RegisterController@store` valide les champs, crée l'utilisateur, le connecte et le redirige.
  ```php
  $validated = $request->validate([
      'name'     => ['required', 'string', 'max:50'],
      'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
      'password' => ['required', 'confirmed', 'min:8'],
      'city'     => ['nullable', 'string', 'max:100'],
  ]);
  $user = User::create($validated);            // cast 'password' => 'hashed' dans User
  event(new Registered($user));                // déclenche l'envoi du mail de vérification (§6.2 bis)
  Auth::login($user);
  $request->session()->regenerate();
  return redirect()->route('verification.notice');
  ```
- **Pourquoi.**
  - On reprend la validation du cours (`unique:users`, `min:8`). La règle `confirmed` impose de ressaisir le mot de passe (champ `password_confirmation`).
  - Le cast `hashed` existe dans le modèle `User` par défaut : le mot de passe est haché par bcrypt, c'est l'équivalent Laravel du `password_hash` du TP1. À montrer à l'oral.

### 6.2 Connexion et déconnexion

- **Choix.** Le code manuel du cours (diapo « Manual authentication »).
  ```php
  public function store(Request $request): RedirectResponse
  {
      $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);
      if (Auth::attempt($credentials, $request->boolean('remember'))) {
          $request->session()->regenerate();          // contre la fixation de session
          return redirect()->intended(route('events.index'));
      }
      return back()->withErrors(['email' => 'Identifiants incorrects.'])->onlyInput('email');
  }

  public function destroy(Request $request): RedirectResponse
  {
      Auth::logout();
      $request->session()->invalidate();
      $request->session()->regenerateToken();
      return redirect()->route('home');
  }
  ```
- **Pourquoi.**
  - C'est la décision de l'équipe : le code est court, et chaque ligne s'explique à l'oral.
  - `regenerate()` évite la fixation de session ; c'est le prolongement des sessions vues dans le cours PHP p.20-22.
  - `intended()` ramène l'utilisateur sur la page qu'il voulait ouvrir avant d'être redirigé par `auth`.
- **À ajouter :** mot de passe oublié et vérification d'email. Ils sont traités au §6.2 bis.

### 6.2 bis Mot de passe oublié et vérification d'email

- **Problème.** Ces deux fonctions demandent d'**envoyer des emails**, ce qui n'est ni au cours ni dans le sujet. Sans starter kit, rien n'est généré : il faut écrire les contrôleurs et les vues.
- **Choix.** On utilise les **briques fournies par Laravel**, sans kit et sans paquet :
  - la façade `Password` (le « password broker ») et la table `password_reset_tokens`, déjà créée par la migration de base ;
  - l'interface `MustVerifyEmail` sur `User`, la colonne `email_verified_at` (déjà présente), le middleware `verified` et les notifications fournies.

  On écrit seulement 2 contrôleurs, 3 vues et 7 routes, en suivant les pages « Resetting Passwords » et « Email Verification » de la documentation Laravel 13.

**Envoi des emails en développement et pendant l'oral**

Trois façons de « recevoir » les emails. Dans les trois cas, le code est **identique** : seul `.env` change.

| | `MAIL_MAILER=log` | Mailpit (local) | Vrai SMTP (Gmail, Brevo…) |
|---|---|---|---|
| Ce qui se passe | l'email est **écrit en texte** dans `storage/logs/laravel.log`, au milieu des autres logs | l'email est envoyé à un **faux serveur mail** sur votre machine, qui le garde et l'affiche dans une page web (`http://localhost:8025`) | l'email part **vraiment** dans la boîte du destinataire |
| Installation | aucune | un programme à installer et lancer (binaire ou Docker) sur chaque machine | un compte chez un fournisseur |
| `.env` | `MAIL_MAILER=log` | `MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025` | hôte, port, identifiant et **mot de passe** du fournisseur |
| Lecture du lien | on cherche le mail dans le fichier et on **copie** une longue URL signée (code HTML brut) | boîte de réception, email mis en page, **lien cliquable** | dans sa vraie boîte mail |
| Sortie du poste | rien ne sort | rien ne sort | les emails sortent (quotas, spam, adresses réelles nécessaires) |
| Secret à protéger | aucun | aucun | mot de passe SMTP, à garder hors du dépôt |

- **Choix (décision de l'équipe) : `log` uniquement, pour l'instant**, en développement comme à la soutenance.
  - Il n'y a rien à installer, et les trois membres ont le même comportement.
  - Les tests n'en dépendent pas (`Notification::fake()`, §13).
  - Pendant la démonstration, on ouvre `storage/logs/laravel.log`, on copie le lien de réinitialisation ou de vérification et on le colle dans le navigateur. Astuce : vider le fichier juste avant (`> storage/logs/laravel.log`), pour que le mail soit seul dedans.
- **Pour plus tard.** Passer à Mailpit ou à un vrai SMTP ne demande **aucune modification du code**, seulement de changer `.env`. Ce changement deviendra utile si l'on ajoute les emails d'information (§10, point 7).
- **Pourquoi pas un vrai SMTP maintenant.** Il n'apporte rien à la démonstration, demande de gérer un mot de passe secret et peut envoyer des emails à des adresses fictives du seeder.

**Mot de passe oublié** (`PasswordResetController`)

```php
public function email(Request $request): RedirectResponse          // POST /forgot-password
{
    $request->validate(['email' => ['required', 'email']]);
    $status = Password::sendResetLink($request->only('email'));
    // Même message que l'email existe ou non : on ne révèle pas quels comptes existent.
    return back()->with('status', __('passwords.sent'));
}

public function update(Request $request): RedirectResponse         // POST /reset-password
{
    $request->validate([
        'token'    => ['required'],
        'email'    => ['required', 'email'],
        'password' => ['required', 'confirmed', 'min:8'],
    ]);
    $status = Password::reset(
        $request->only('email', 'password', 'password_confirmation', 'token'),
        function (User $user, string $password) {
            $user->forceFill(['password' => $password])        // haché par le cast 'hashed'
                 ->setRememberToken(Str::random(60));          // déconnecte les autres appareils « se souvenir de moi »
            $user->save();
        }
    );
    return $status === Password::PASSWORD_RESET
        ? redirect()->route('login')->with('status', __($status))
        : back()->withErrors(['email' => __($status)]);
}
```

- **Pourquoi le même message dans tous les cas.** Si le site répondait « aucun compte avec cet email », n'importe qui pourrait tester des adresses pour savoir qui est inscrit. La documentation renvoie le statut réel ; on choisit de le masquer.
- **Pourquoi `throttle:6,1`.** On limite à 6 demandes par minute, pour empêcher d'inonder une boîte mail.
- **Sécurité du jeton.** Laravel le stocke **haché** dans `password_reset_tokens`, il expire au bout de 60 minutes (`config/auth.php`) et ne sert qu'une fois.
- **Compte anonymisé.** Son email est `deleted-…@example.invalid` : la demande ne trouve personne, et rien n'est envoyé.

**Vérification d'email** (`EmailVerificationController`)

```php
class User extends Authenticatable implements MustVerifyEmail { … }

public function notice(Request $request): View|RedirectResponse    // GET /email/verify
{
    return $request->user()->hasVerifiedEmail()
        ? redirect()->route('events.index')
        : view('auth.verify-email');
}

public function verify(EmailVerificationRequest $request): RedirectResponse   // GET /email/verify/{id}/{hash}
{
    $request->fulfill();                     // vérifie id + hash, remplit email_verified_at
    return redirect()->route('events.index')->with('status', 'Adresse vérifiée.');
}

public function send(Request $request): RedirectResponse           // POST /email/verification-notification
{
    $request->user()->sendEmailVerificationNotification();
    return back()->with('status', 'Un nouveau lien vous a été envoyé.');
}
```

- **Pourquoi un lien signé (`signed`).** L'URL contient une signature calculée avec `APP_KEY`. On ne peut pas fabriquer un lien qui vérifierait l'adresse de quelqu'un d'autre, et le lien expire.
- **`EmailVerificationRequest`** est une FormRequest fournie par Laravel. C'est la seule qu'on utilise : la réécrire à la main n'aurait aucun intérêt et ferait perdre la vérification du hash.
- **Changement d'email dans le profil.** Si l'email change, on remet `email_verified_at` à `null` et on renvoie le mail de vérification. Sinon, on pourrait vérifier une adresse puis la remplacer par une adresse non vérifiée.
- **À vérifier dans la doc 13.x.** Laravel associe lui-même l'évènement `Registered` à l'envoi du mail de vérification. Si ce n'est pas le cas dans votre version, on appelle `$user->sendEmailVerificationNotification()` directement dans `RegisterController@store`.
- **Traductions.** Le texte des emails fournis est en anglais. On le traduit avec des clés JSON (`lang/fr.json`) pour les phrases de la notification, et avec `lang/fr/passwords.php` pour les statuts.
- **Hors cours, à présenter comme tel.** Ce sont des fonctions standard de Laravel. Le code ajouté est court, et chaque ligne s'explique (jeton haché, lien signé, limitation de débit).

### 6.3 Modification et suppression du compte (anonymisation)

- **Problème.** Le sujet dit : « ses inscriptions sont supprimées, ses évènements à venir sont annulés et son profil est anonymisé ».
- **Choix (décision de l'équipe).** La ligne `users` est **conservée et anonymisée**. On ne la supprime pas.
- **Étape 1 : page de confirmation** (`GET /profile/delete`). Elle annonce :
  - « X évènements à venir seront annulés » ;
  - « Y personnes inscrites seront prévenues » ;
  - « Z inscriptions seront supprimées ».

  Le formulaire final demande **le mot de passe**, vérifié avec la règle `current_password`. Le bouton final est explicite.
- **Étape 2 : `ProfileController@destroy`, dans une transaction.**
  ```php
  DB::transaction(function () use ($user) {
      // 1. Annuler les évènements à venir (non passés, non annulés), même sans inscrit
      $user->hostedEvents()->where('status', Event::STATUS_OPEN)->get()
          ->reject(fn (Event $e) => $e->isPast())
          ->each(fn (Event $e) => $e->update(['status' => Event::STATUS_CANCELLED]));

      // 2. Supprimer toutes ses inscriptions
      $user->registrations()->delete();

      // 3. Anonymiser
      $user->update([
          'name'          => 'Utilisateur supprimé',
          'email'         => 'deleted-'.$user->id.'@example.invalid',
          'password'      => Str::random(64),     // haché par le cast : connexion impossible
          'city'          => null,
          'is_admin'      => false,
          'anonymized_at' => now(),
      ]);
      $user->gameRequests()->where('status', GameRequest::STATUS_PENDING)->delete();
  });
  Auth::logout();
  $request->session()->invalidate();
  $request->session()->regenerateToken();
  ```
- **Pourquoi anonymiser plutôt que supprimer.**
  - C'est le mot du sujet.
  - Les clés étrangères restent valides : pas de `nullOnDelete`, pas de `null` à gérer dans chaque vue (`$event->host?->name`).
  - Les commentaires restent lisibles (« Utilisateur supprimé : on joue à quelle heure ? ») et les évènements passés gardent un organisateur.
  - L'email devient unique et invalide, et le mot de passe aléatoire : la connexion est impossible sans code supplémentaire.
- **Pourquoi annuler tous les évènements à venir, même sans inscrit.** Une seule règle à expliquer (choix.pdf §2). On pourrait supprimer ceux qui n'ont aucun inscrit actif, mais cela ferait deux comportements.
- **Pourquoi une transaction.** Si l'anonymisation échoue après l'annulation, on ne veut pas d'un état à moitié fait.
- **Effet de bord à connaître.** Supprimer les inscriptions de l'utilisateur, y compris sur des évènements **passés**, fait baisser le nombre de participants affiché dans l'historique. C'est conforme au sujet et acceptable.
- **Profil (`update`).** Nom, email (`Rule::unique('users')->ignore($user->id)`) et ville. Le changement de mot de passe est optionnel ; il demande `current_password`. Si l'email change, il faut le vérifier de nouveau (§6.2 bis).

### 6.4 Catalogue et recherche (`EventController@index`)

- **Choix.** Des `if` successifs sur les filtres, à la manière du TP3 et du workshop.
  ```php
  $query = Event::query()
      ->with(['game', 'host'])
      ->withMin('sessions', 'starts_at')
      ->withCount(['registrations as participants_count' =>
          fn ($q) => $q->whereIn('status', Registration::COUNTED_STATUSES)])
      ->where('status', Event::STATUS_OPEN);                       // annulés masqués

  if (! $request->boolean('include_past')) {                       // passés masqués par défaut
      $query->whereHas('sessions', fn ($q) => $q->where('starts_at', '>=', now()));
  }
  if ($request->filled('q')) {                                     // titre OU nom du jeu
      $term = '%'.$request->string('q').'%';
      $query->where(function ($q) use ($term) {                    // parenthèses obligatoires (voir plus bas)
          $q->where('title', 'like', $term)
            ->orWhere('game_label', 'like', $term)
            ->orWhereHas('game', fn ($g) => $g->where('name', 'like', $term));
      });
  }
  if ($request->filled('game_id')) { $query->where('game_id', $request->integer('game_id')); }
  if ($request->filled('type'))    { $query->where('type', $request->string('type')); }
  if ($request->filled('city'))    { $query->where('city', $request->string('city')); }
  if ($request->filled('date'))    { $query->whereHas('sessions',
                                       fn ($q) => $q->whereDate('starts_at', $request->date('date'))); }

  if ($city = $request->user()?->city) {                           // ma ville d'abord
      $query->orderByRaw('CASE WHEN events.city = ? THEN 0 ELSE 1 END', [$city]);
  }
  $events = $query->orderBy('sessions_min_starts_at')->paginate(12)->withQueryString();
  ```
- **Pourquoi.**
  - **`withQueryString()`** garde les filtres d'une page à l'autre (choix.pdf §4).
  - **`orderByRaw` avec un binding `?`** : la ville n'est jamais concaténée dans le SQL. C'est l'inverse du contre-exemple d'injection du cours PHP p.29.
  - **Comparaison de ville.** Avec la collation MySQL par défaut (`utf8mb4_unicode_ci`), elle ignore la casse : « paris » = « Paris ». On ajoute un `trim()` à l'enregistrement.
  - **`withMin`** trie par première séance sans jointure manuelle. À vérifier dans la doc ; l'attribut produit s'appelle `sessions_min_starts_at`.
  - **Annulés masqués** du catalogue, mais visibles par lien direct, dans « Mes inscriptions » et dans « Mes évènements ».
  - **`paginate(12)`** plutôt que `simplePaginate` : afficher les numéros de page est plus pratique pour un catalogue. Les deux sont au cours.
- **Problème : un évènement en cours apparaît-il ?** Avec le filtre « au moins une séance future », une campagne commencée mais pas finie reste visible. C'est voulu : elle n'est pas « passée ». Elle n'accepte simplement plus d'inscriptions.
- **Recherche « par nom » (décision de l'équipe).** Elle cherche dans le **titre** de l'évènement **et** dans le **nom du jeu** : jeu de la liste (`games.name`) ou jeu noté librement (`events.game_label`, §6.14). « Catan » trouve donc une soirée intitulée « Jeux du lundi » si le jeu est Catan.
- **Pourquoi le `where(function …)`.** Sans lui, le SQL produit serait `status = 'open' AND … AND title LIKE ? OR game_label LIKE ?`. Comme `AND` passe avant `OR`, le `OR` ferait **sauter tous les autres filtres**, et les évènements annulés réapparaîtraient. La closure ajoute les parenthèses : `… AND (title LIKE ? OR game_label LIKE ? OR EXISTS(…))`. C'est un piège classique, bon à montrer à l'oral.
- **Différence avec le filtre « jeu ».** Le `<select>` « jeu » filtre exactement sur `game_id`, donc seulement sur les jeux de la liste. La recherche texte couvre aussi les jeux notés librement.

### 6.5 Création et modification d'un évènement

- **Choix.** Un seul formulaire (`_form.blade.php`) avec tous les champs. Les champs propres à un type sont regroupés dans des `<fieldset>` titrés (par exemple « Inscriptions (sauf salon) » ou « Série (rencontre régulière) »). Ils sont validés côté serveur avec des règles conditionnelles.
  ```php
  $rules = [
      'title'           => ['required', 'string', 'max:100'],
      'description'     => ['required', 'string', 'max:5000'],
      'type'            => ['required', Rule::in(array_keys(Event::TYPES))],
      'game_id'         => ['nullable', 'exists:games,id'],
      'game_label'      => ['nullable', 'prohibits:game_id', 'string', 'max:100'],  // « Autre jeu »
      'request_game'    => ['boolean'],                                              // « Demander l'ajout à la liste »
      'city'            => ['required', 'string', 'max:100'],
      'address'         => ['nullable', 'string', 'max:255'],
      'acceptance_mode' => ['exclude_if:type,convention', 'required', Rule::in([Event::MODE_AUTO, Event::MODE_MANUAL])],
      'min_players'     => ['exclude_if:type,convention', 'required', 'integer', 'min:1'],
      'max_players'     => ['exclude_if:type,convention', 'required', 'integer', 'gte:min_players', 'max:100'],
      'starts_at'       => ['required', 'date', 'after:now'],
      'ends_at'         => ['nullable', 'date', 'after:starts_at'],
      // série (rencontre régulière)
      'generate_series' => ['boolean'],
      'frequency'       => ['exclude_unless:generate_series,1', 'required', Rule::in([...])],
      'until'           => ['exclude_unless:generate_series,1', 'required', 'date', 'after:starts_at'],
  ];
  ```
- **Pourquoi pas de JavaScript obligatoire.** Le JS n'est pas au cours, et la validation serveur est de toute façon obligatoire (« the controller should always validate »). Un petit script facultatif pourra masquer les fieldsets inutiles ; le site marche sans lui.
- **`exclude_if`** retire le champ des données validées. Un salon n'enregistre donc jamais de `max_players`, même si quelqu'un l'envoie.
- **Adresse facultative** pour qu'un salon puisse ne donner qu'une ville, avec le lien dans la description. Pour les autres types, on peut la rendre obligatoire avec `required_unless:type,convention`.
- **Problème : le jeu n'est pas dans la liste.** Voir le §6.14 : l'hôte note le nom lui-même (`game_label`) et peut cocher « Demander l'ajout de ce jeu à la liste ». La règle `prohibits:game_id` interdit de remplir les deux à la fois.
- **Création d'une partie ponctuelle, d'une campagne ou d'un salon.** Dans une transaction : `$event = $request->user()->hostedEvents()->create($data)` puis `$event->sessions()->create([...])` pour la première séance.
  - Pour une **campagne**, la page de l'évènement propose ensuite à l'hôte d'**ajouter les séances suivantes** (`EventSessionController`).
  - **Pourquoi.** Ajouter un nombre variable de lignes dans un formulaire demande du JS. Un formulaire d'ajout d'une séance, répété autant que nécessaire, n'en demande pas. C'est aussi du REST propre (`POST /events/{event}/sessions`).
- **Modification (`update`).**
  - **`Gate::authorize('manage-event', $event)`**.
  - **Le type n'est pas modifiable** : passer d'une campagne à une partie ponctuelle rendrait les séances incohérentes. Le champ est affiché en lecture seule dans `edit`.
  - **`max_players` ne peut pas descendre sous le nombre d'inscrits comptés.** Règle `'max_players' => [..., 'min:'.$event->participantsCount()]`.
- **Séances d'une campagne.**
  - On ne peut pas supprimer la dernière séance restante.
  - On ne peut pas modifier une séance passée.
  - Modifier la **première** séance déplace la date limite de désinscription. C'est accepté, et les inscrits le voient sur la page.

### 6.6 Rencontre régulière : générer la série

- **Choix.** La case « Créer toute la série » apparaît pour le type `regular`. Les champs `frequency` et `until` s'y ajoutent.
- **Aperçu (`POST /events/preview`).** Mêmes règles de validation, puis :
  ```php
  $dates = Event::generateSeries(Carbon::parse($v['starts_at']), Carbon::parse($v['until']), $v['frequency']);
  return back()->withInput()->with('preview', $dates);
  ```
  La vue `create` affiche la liste des dates sous le formulaire, toujours pré-rempli grâce à `old()`. L'utilisateur clique ensuite sur « Créer ». Le bouton « Aperçu » utilise `formaction="{{ route('events.preview') }}"` : un seul formulaire, deux boutons.
- **Création (`store`).** Dans une transaction, un évènement est créé par date, avec le même `series_id = (string) Str::uuid()` et une séance chacun. La durée (`ends_at - starts_at`) de la première séance est recopiée.
- **Pourquoi l'aperçu.** Il évite de créer 30 évènements par erreur, sans JS. La génération est une méthode pure, donc l'aperçu ne coûte presque rien (choix.pdf §1).
**Modifier, annuler ou supprimer : une date ou toute la série (décision de l'équipe)**

- **Choix.** Pas de nouvelles routes. Les formulaires `update`, `cancel` et `destroy` d'un évènement qui fait partie d'une série affichent deux boutons radio :
  - « **Cette date seulement** » (`scope=one`, coché par défaut) ;
  - « **Toutes les dates à venir de la série** » (`scope=series`).

  Constantes : `Event::SCOPE_ONE`, `Event::SCOPE_SERIES`. Validation : `'scope' => ['required', Rule::in([...])]`.
- **« Toute la série » = les dates à venir et non annulées.** On ne modifie jamais une date passée : ce serait réécrire l'historique. On ne touche pas non plus une date déjà annulée.
  ```php
  // Dans Event
  public function targetsFor(string $scope): Collection
  {
      if ($scope === self::SCOPE_ONE || ! $this->isInSeries()) {
          return collect([$this]);
      }
      return $this->seriesSiblings()->with('sessions')->get()
          ->reject(fn (Event $e) => $e->isPast() || $e->isCancelled());
  }
  ```
  Le contrôleur fait toujours `foreach ($event->targetsFor($scope) as $target)` : un seul chemin de code pour les deux cas.

- **Modifier (`update`).**
  - **Champs communs**, appliqués à toutes les dates visées : titre, description, jeu, ville, adresse, mode d'acceptation, minimum et maximum.
  - **Date et heure.**
    - `scope=one` : on peut changer la date et l'heure de cette séance.
    - `scope=series` : deux réglages, que l'on peut combiner.
      - **L'heure** (et la durée) : chaque séance garde son jour et reçoit la nouvelle heure avec `setTimeFrom()`.
      - **Un décalage de N jours** (décision de l'équipe), champ `shift_days`, appliqué à **toutes** les dates visées : `$session->starts_at->copy()->addDays($n)`, et de même pour `ends_at`. Validation : `'shift_days' => ['nullable', 'integer', 'between:-30,30', 'not_in:0']`. Un nombre négatif avance la série.
    - **Contrôles sur le décalage**, faits sur **toutes** les dates avant d'en modifier une seule (tout ou rien, dans la transaction) :
      - aucune date décalée ne doit tomber dans le **passé** ;
      - aucune date décalée ne doit tomber le **même jour** qu'une autre date de la série restée hors du décalage (une date passée ou annulée).

      Si un contrôle échoue, rien n'est modifié et le message cite la date en cause.
    - **Pourquoi un décalage plutôt qu'un « nouveau jour ».** « Tout décaler de 1 jour » (le lundi devient mardi) a le même sens pour toutes les fréquences et se calcule en une ligne. Recalculer la série à partir d'un nouveau jour obligerait à régénérer les dates, donc à supprimer puis recréer des évènements qui ont déjà des inscrits.
    - **Effet à connaître.** Une série « 2ᵉ mardi du mois » décalée de 1 jour devient « le lendemain du 2ᵉ mardi », pas « 2ᵉ mercredi ». Les dates sont déplacées, la règle n'est pas recalculée. C'est voulu, et le formulaire l'annonce.
    - **Inscrits.** Leurs inscriptions sont conservées sur les dates déplacées. Le délai de 2 jours se calcule sur la **nouvelle** date. Une ligne « Date modifiée le … » s'affiche sur l'évènement : on compare `sessions.updated_at` à `created_at`, sans nouvelle colonne.
    - **Aperçu (facultatif).** Le bouton « Aperçu des nouvelles dates » réutilise le principe de la création (§6.6, `formaction` vers une route `events.preview-update`). Il est utile mais pas indispensable.
  - **Maximum.** On vérifie **chaque** date visée : le maximum ne peut pas descendre sous le nombre d'inscrits d'aucune d'elles. Si une date bloque, **rien** n'est modifié et le message cite la date : « Le lundi 12 janvier a déjà 8 inscrits. »
  - **Transaction.** Toute la boucle est dans `DB::transaction()`. Si une mise à jour échoue au milieu, aucune date n'est modifiée.
  - **Une date modifiée seule reste dans la série.** Elle garde son `series_id`. Une modification ultérieure de « toute la série » **écrase** ses champs communs. Le formulaire l'annonce : « Les modifications faites date par date seront remplacées. » C'est le comportement des agendas courants, et il évite une colonne « détachée de la série ».
- **Annuler (`cancel`).** `scope=series` passe toutes les dates visées à `cancelled`. Chaque inscrit voit la bannière sur **chaque** date annulée, dans « Mes inscriptions ».
- **Supprimer (`destroy`).**
  - `scope=one` : règle habituelle (aucun inscrit actif, §6.7).
  - `scope=series` : autorisé **seulement si aucune** des dates à venir n'a d'inscrit actif. Sinon, **refus** (décision de l'équipe) : rien n'est supprimé, et un message d'erreur liste les dates concernées.
    ```php
    $blocking = $targets->filter(fn (Event $e) => $e->hasActiveRegistrations());
    if ($blocking->isNotEmpty()) {
        return back()->withErrors(['series' =>
            'Impossible de supprimer la série : il y a des inscrits sur les dates à venir suivantes : '
            .$blocking->map(fn (Event $e) => $e->startsAt()->translatedFormat('l j F'))->join(', ')
            .'. Vous pouvez annuler la série à la place.'
        ]);
    }
    ```
  - **Pourquoi tout ou rien.** Supprimer certaines dates et en annuler d'autres en un seul clic donnerait un résultat difficile à prévoir pour l'hôte. Le message lui dit exactement pourquoi c'est refusé et ce qu'il peut faire à la place.
- **Droits.** On vérifie `Gate::authorize('manage-event', $target)` pour **chaque** date visée (ou `delete-event`). En pratique, toutes les dates ont le même hôte. La vérification ne coûte rien et ne repose pas sur cette supposition.
- **Affichage.** La page d'un évènement de série liste « Autres dates de cette série », avec des liens. « Mes évènements » regroupe les dates d'une même série sous un titre commun.

### 6.7 Suppression ou annulation

- **Choix.** Deux boutons et deux routes.
  - **« Supprimer »** (`DELETE`) : visible seulement si `@can('delete-event', $event)`, c'est-à-dire sans inscription **active** (`accepted` ou `withdrawal_requested`). Le contrôleur revérifie avec `Gate::authorize('delete-event', $event)`. La suppression emporte en cascade les séances, les commentaires et les autres inscriptions (`pending`, `refused` ou `withdrawn`).
  - **« Annuler »** (`PATCH /cancel`) : passe `status` à `cancelled`. L'évènement reste consultable. Une **bannière rouge** apparaît sur sa page et sur la ligne correspondante de « Mes inscriptions ».
- **Pourquoi « inscrits actifs » (décision de l'équipe).** Une personne refusée ou désinscrite n'attend plus rien de l'évènement, et une demande en attente n'a jamais obtenu de place. Seuls ceux qui **ont une place** bloquent la suppression. Il faut savoir énoncer cette définition (`ACTIVE_STATUSES`, §2.4) à l'oral.
- **Formulaire de suppression.** Il est caché et lié au bouton par `form="delete-form"`, comme dans le workshop. On ajoute un `onclick="return confirm(...)"`, une seule ligne de JS facultative.

### 6.8 S'inscrire : transaction et verrou

- **Problème.** Deux personnes peuvent prendre la dernière place au même instant. Les deux lisent « 5/6 », les deux insèrent, et l'évènement passe à 7/6.
- **Choix (décision de l'équipe).** Une transaction qui **verrouille la ligne de l'évènement**. Verrouiller les inscriptions déjà existantes ne suffirait pas : cela n'empêcherait pas deux nouvelles insertions.
  ```php
  public function store(Request $request, Event $event): RedirectResponse
  {
      Gate::authorize('register-event', $event);
      try {
          DB::transaction(function () use ($request, $event) {
              $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();  // 1. verrou
              if (! $locked->registrationsOpen()) {                                     // 2. relit l'état sous verrou
                  throw new RegistrationException('Les inscriptions sont fermées ou l\'évènement est complet.');
              }
              $registration = Registration::firstOrNew([
                  'event_id' => $locked->id, 'user_id' => $request->user()->id,
              ]);
              if ($registration->exists && ! in_array($registration->status, [Registration::STATUS_WITHDRAWN])) {
                  throw new RegistrationException('Vous avez déjà une demande pour cet évènement.');
              }
              $registration->status = $locked->acceptance_mode === Event::MODE_AUTO
                  ? Registration::STATUS_ACCEPTED
                  : Registration::STATUS_PENDING;
              $registration->save();
          });                                                                           // 3. commit, verrou relâché
      } catch (RegistrationException $e) {
          return back()->withErrors(['registration' => $e->getMessage()]);
      }
      return back()->with('status', 'Inscription enregistrée.');
  }
  ```
- **Pourquoi relire dans la transaction.**
  - La Gate `register-event` a été évaluée **avant** le verrou, sur une donnée qui a pu changer.
  - Seule la relecture sous verrou fait foi. La Gate sert surtout à afficher le bon message et à cacher le bouton.
- **Acceptation manuelle.** `RegistrationController@accept` utilise **la même transaction et le même verrou** : il relit l'évènement, vérifie `! isFull()`, puis passe l'inscription à `accepted`. Sinon l'hôte pourrait accepter au-delà du maximum pendant qu'une inscription automatique arrive, par exemple si le mode a changé.
- **Double clic.** La contrainte `UNIQUE(event_id, user_id)` est le filet de sécurité final.
- **Pour l'oral.** Un test de concurrence automatisé est difficile. Décrire le scénario (A et B lisent 5/6…) et montrer où le verrou sérialise les deux requêtes suffit à prouver que le problème est compris.
- **Hors cours.** `DB::transaction` et `lockForUpdate` ne sont pas dans les supports. Ce sont les outils standard de la doc Laravel (« Pessimistic Locking ») et de MySQL InnoDB (`SELECT … FOR UPDATE`).

### 6.9 Se désinscrire

- **Choix.** `PATCH /registrations/{registration}/withdraw`, avec `Gate::authorize('withdraw-registration', ...)`.
  - Inscription `pending` : passe à `withdrawn` **à tout moment**. Elle ne tient aucune place.
  - Inscription `accepted` et `$event->allowsFreeWithdrawal()` : passe à `withdrawn`, la place est libérée.
  - Inscription `accepted` à **moins de 2 jours** de la (première) séance, **quel que soit le type** : passe à **`withdrawal_requested`**. Message : « Votre demande a été transmise à l'hôte. » L'hôte voit la demande dans la liste des inscrits, avec un bouton « Retirer » (`remove`, qui passe la ligne à `withdrawn`).
- **Pourquoi le même délai pour tous les types (décision de l'équipe).**
  - Une partie ponctuelle à 4 joueurs est aussi gênée qu'une campagne par un désistement la veille.
  - On n'a **qu'une règle** à coder et à expliquer : `allowsFreeWithdrawal()` ne teste plus le type.
  - Rencontre régulière : chaque date est un évènement à part (§2.2), donc le délai porte sur **cette** date. Se désinscrire du lundi 12 ne change rien au lundi 19.
- **Calcul du délai.** `now()->lt($event->startsAt()->copy()->subDays(Event::FREE_WITHDRAWAL_DAYS))`. On utilise `copy()` pour ne pas modifier la date d'origine : les objets Carbon sont modifiables. Le fuseau `Europe/Paris` est requis (§0.2). Le délai est une constante de classe : on le change à un seul endroit.
- **Pourquoi passer le statut à `withdrawn` plutôt que supprimer la ligne.**
  - On garde l'historique.
  - L'hôte voit qui s'est désinscrit.
  - Les règles « réinscription autorisée » et « refusé = définitif » (§2.5) restent applicables.
- **Autres types après le début.** On ne se désinscrit plus d'un évènement commencé ou passé : le bouton est masqué et le contrôleur refuse.

### 6.10 Gestion des inscrits par l'hôte

- **Où.** Une section « Gestion des inscriptions » dans `events/show`, visible avec `@can('manage-event', $event)`. Elle contient trois listes :
  - en attente : boutons Accepter et Refuser ;
  - acceptés : bouton Retirer ;
  - désinscriptions demandées : bouton Retirer, mis en évidence.
- **Fermer ou rouvrir les inscriptions.** `PATCH /events/{event}/registrations-closed` inverse le booléen `registrations_closed`.
- **Minimum non atteint.** Une alerte s'affiche sur la page de l'évènement, pour tous, tant que `isBelowMinimum()` est vrai. L'hôte y voit le bouton « Annuler l'évènement ». « Maintenir » ne demande aucune action : l'hôte ne fait rien.
  - **Pourquoi aucune colonne pour « maintenu » (décision de l'équipe : l'alerte reste).** Le sujet demande seulement que l'hôte puisse décider. L'alerte reste une information utile aux inscrits (« il manque 2 joueurs ») et disparaît d'elle-même quand le minimum est atteint.

### 6.11 Commentaires

- **Choix.** `POST /events/{event}/comments`, ouvert à **tout utilisateur connecté**, même non inscrit. Le sujet cite des « questions sur le lieu, le niveau de jeu », qu'on pose justement **avant** de s'inscrire.
  - Validation : `'body' => ['required', 'string', 'max:2000']`.
  - Affichage avec `{{ }}` et `nl2br(e($comment->body))`, pour garder les retours à la ligne sans désactiver l'échappement.
- **Suppression par l'auteur ou par l'hôte** (Gate `delete-comment`, décision de l'équipe). Le sujet ne la demande pas, mais un hôte doit pouvoir retirer un message déplacé sur son évènement.
  - Le bouton « Supprimer » s'affiche sous chaque commentaire avec `@can('delete-comment', $comment)`, et le contrôleur revérifie avec `Gate::authorize`.
  - La suppression est réelle (`$comment->delete()`), sans « message supprimé » à la place. Un fil de questions-réponses reste lisible sans le message retiré.
  - L'hôte ne peut supprimer que les commentaires de **ses** évènements. Un administrateur n'a pas ce droit (§4.1).
- **Adresse.** Elle ne doit pas fuiter dans les commentaires : c'est à l'hôte de ne pas l'y écrire. On peut l'indiquer sous le champ (« L'adresse exacte est visible des inscrits acceptés »).

### 6.12 « Mes évènements », « Mes inscriptions » et historique

- **Choix.** Deux pages, chacune avec deux sections : **À venir** et **Historique**.
  - `EventController@mine` : `$request->user()->hostedEvents()` avec les mêmes `with`, `withMin` et `withCount` que le catalogue, **annulés compris** (badge « Annulé »).
  - `RegistrationController@index` : les inscriptions de l'utilisateur avec `event.sessions` et le statut de chacune. Une **bannière** apparaît si l'évènement est annulé.
- **Historique.** Les évènements dont `isPast()` est vrai sont affichés avec une classe CSS `is-past` (opacité réduite), mais restent cliquables (« grisés mais consultables »).
- **Pourquoi séparer en PHP plutôt qu'avec deux requêtes.** Les listes d'un utilisateur sont petites. `$events->partition(fn ($e) => ! $e->isPast())` sur la collection est lisible et réutilise `isPast()`.

### 6.13 Accueil

- **Choix.** `HomeController@index` affiche :
  - les 6 prochains évènements, en commençant par ceux de la ville de l'utilisateur (même requête que le catalogue, extraite dans un **scope** `Event::scopeUpcoming()`) ;
  - les prochains salons ;
  - des liens vers le catalogue et vers « Créer un évènement ».
- **Pourquoi un scope.** Il factorise la base de requête entre l'accueil et le catalogue. C'est une méthode de modèle, donc cohérente avec « règles dans les modèles ».

### 6.14 Jeu absent de la liste et demandes d'ajout

- **Problème.** Le jeu se choisit dans une liste (`games`), qui sert au filtre « jeu » et plus tard aux alertes « même jeu ». Si n'importe quel hôte pouvait l'enrichir, la liste se remplirait vite de doublons et de fautes (« Catan », « catane », « Colons de Catane »). Mais un hôte dont le jeu manque doit quand même pouvoir publier.
- **Choix (décision de l'équipe).** Deux mécanismes séparés.
  1. **Noter le jeu soi-même.** Dans le formulaire : un `<select>` des jeux, avec une option « Autre jeu… », plus un champ texte `game_label`. Le nom libre est enregistré **sur l'évènement**. Il s'affiche partout grâce à `$event->gameName()` et il est trouvé par la recherche texte (§6.4). L'évènement est publié immédiatement.
  2. **Demander l'ajout à la liste.** Une case « Demander l'ajout de ce jeu à la liste » sous le champ libre. Si elle est cochée, `store` crée aussi une ligne `game_requests` en `pending`.
     ```php
     if ($request->boolean('request_game') && filled($validated['game_label'] ?? null)) {
         GameRequest::firstOrCreate(
             ['name' => trim($validated['game_label']), 'status' => GameRequest::STATUS_PENDING],
             ['user_id' => $request->user()->id],
         );
     }
     ```
     `firstOrCreate` évite deux demandes identiques en attente : la seconde rejoint la première.
- **Traitement par un administrateur** (`Admin\GameRequestController`, Gate `admin`).
  - `index` : les demandes en attente, avec le nombre d'évènements qui utilisent ce nom libre et la liste des jeux proches (`games.name LIKE`), pour repérer les doublons.
  - `approve` : dans une transaction,
    ```php
    $game = Game::firstOrCreate(['name' => $request->string('name')]);   // nom corrigé possible
    Event::whereNull('game_id')->where('game_label', $gameRequest->name)
         ->update(['game_id' => $game->id, 'game_label' => null]);         // rattache les évènements
    $gameRequest->update(['status' => GameRequest::STATUS_APPROVED]);
    ```
    L'administrateur peut **corriger le nom** avant de valider (« catane » devient « Catan »), ou choisir un jeu existant si c'est un doublon. Dans les deux cas, les évènements qui utilisaient ce nom libre sont rattachés au jeu de la liste.
  - `reject` : statut `rejected`. Les évènements gardent leur nom libre ; rien d'autre ne change.
- **Côté hôte.** « Mes évènements » affiche le statut de ses demandes (en attente, ajouté, refusé). Il n'y a pas d'email : ce n'est pas au cours, et ce n'est pas nécessaire.
- **Pourquoi pas `firstOrCreate` directement sur `games`.** C'était la proposition initiale. Elle évite les doublons **exacts** seulement. La validation par un administrateur garde une liste propre, et le nom libre ne bloque jamais l'hôte.
- **Pourquoi `game_label` sur l'évènement plutôt qu'un lien vers la demande.** L'évènement doit afficher un jeu même si la demande est refusée. Un simple texte suffit, et le rattachement se fait par le nom au moment de la validation.
- **Limite connue.** Si l'administrateur corrige le nom, seuls les évènements qui ont **exactement** le nom de la demande sont rattachés. Les variantes restent en nom libre. C'est acceptable pour un projet étudiant.

---

## 7. Vues Blade

### 7.1 Layout

`resources/views/components/layout.blade.php` contient :

- `<head>` avec `<title>{{ $title ?? 'Rencontres jeux' }}</title>` et `@vite(['resources/css/app.css'])`. Tailwind est fourni par l'installation par défaut ; à défaut, une feuille CSS simple suffit.
- **Navigation.**
  - Pour tous : Catalogue.
  - `@auth` : Créer un évènement, Mes évènements, Mes inscriptions, Profil, et le bouton Déconnexion (un formulaire POST avec `@csrf`).
  - `@can('admin')` : Demandes de jeux, avec le nombre de demandes en attente.
  - Si l'email n'est pas vérifié : un bandeau « Vérifiez votre adresse email », avec le bouton « Renvoyer le lien ».
  - `@guest` : Connexion, Inscription.
- **Messages flash** : `@if (session('status')) … @endif`.
- **Erreurs globales** : `@error('registration')`.
- Le contenu de la page : `{{ $slot }}`.

**Pourquoi.** Le cours impose un layout en composant unique. Le TP3 dupliquait la navigation dans 4 fichiers, ce qui posait problème.

### 7.2 Règles d'affichage

- **Toujours `{{ }}`, jamais `{!! !!}`** (protection XSS). Les liens écrits dans une description restent donc du texte, non cliquables (§2.7). Seule exception : `{!! nl2br(e($texte)) !!}`, qui **échappe d'abord** le texte avec `e()`, puis insère les `<br>`.
- **`@csrf` dans chaque formulaire non-GET**, et `@method('PATCH')` ou `@method('DELETE')`.
- **`old('champ', $event->champ ?? '')`** pour pré-remplir les formulaires après une erreur, et `@selected(...)` / `@checked(...)` pour les listes et les cases.
- **Adresse et participants** affichés dans un bloc `@can('view-event-details', $event) … @else « Adresse visible après acceptation » @endcan`.
- **Badges** (`<x-event-badges :event="$event" />`) : Annulé, Passé, Complet, Inscriptions closes, Minimum non atteint (`n/min`).
- **Dates** affichées avec `->translatedFormat('l j F Y à H\hi')`. Avec `APP_LOCALE=fr`, on obtient « lundi 14 décembre 2026 à 18h30 ». À vérifier : Carbon utilise la locale de l'application.

---

## 8. Factories et seeders

- **`UserFactory`** : ajout de `city`, tirée d'une petite liste fixe (Besançon, Belfort, Montbéliard, Dijon). Des valeurs identiques sont nécessaires pour que le tri « ma ville d'abord » soit visible.
- **`EventFactory`** avec des **états** (le cours montre `unverified()`) : `oneShot()`, `campaign()`, `convention()`, `manual()`, `cancelled()`. Un hook `afterCreating` crée les séances selon le type.
- **`EventSessionFactory`** avec les états `past()` et `upcoming()`.
- **`GameSeeder`** : une vraie liste (Donjons & Dragons 5e, L'Appel de Cthulhu, Catan, Dixit, Les Aventuriers du Rail, Codenames, 7 Wonders, Pathfinder…). Des noms comme « game42 » ne rendraient pas la démo crédible.
- **`DemoSeeder`** : des comptes connus et un scénario par règle à montrer à l'oral.

  | Compte | Mot de passe | Rôle dans la démo |
  |---|---|---|
  | `hote@example.com` | `password` | hôte de plusieurs évènements |
  | `joueur@example.com` | `password` | inscrit à plusieurs évènements |
  | `nouveau@example.com` | `password` | aucun lien, pour tester l'inscription |
  | `ADMIN_EMAIL` du `.env` | `ADMIN_PASSWORD` du `.env` | **compte dédié** à l'administration, créé par `AdminSeeder` (§4.1) |
  | `nonverifie@example.com` | `password` | `email_verified_at = null`, pour montrer le blocage `verified` |

  Tous les autres comptes sont créés vérifiés : la factory remplit `email_verified_at` par défaut.

  Scénarios :
  - une partie **complète** (6/6), pour montrer le bouton désactivé ;
  - une partie **sous le minimum**, pour montrer l'alerte ;
  - une campagne qui commence **dans 1 jour**, pour montrer la demande de désinscription ;
  - une campagne qui commence **dans 10 jours**, pour montrer la désinscription libre ;
  - un évènement **annulé** où `joueur` est inscrit, pour montrer la bannière ;
  - des évènements **passés**, pour montrer l'historique grisé ;
  - une **série** de rencontres régulières (le lundi au CROUS), dont une date déjà modifiée seule ;
  - un **salon** avec un lien dans sa description ;
  - un évènement avec un **jeu noté librement** et une **demande d'ajout** en attente, pour la démonstration administrateur ;
  - un évènement en **acceptation manuelle** avec 2 demandes en attente ;
  - quelques commentaires.
- **`DatabaseSeeder`** appelle les seeders dans l'ordre : `GameSeeder`, `AdminSeeder`, utilisateurs aléatoires, `DemoSeeder`, puis des évènements aléatoires.
- **Pourquoi.** Les factories et les seeders sont imposés par le sujet. Un jeu de démonstration scénarisé rend l'oral bien plus convaincant (choix.pdf §6). Une seule commande, `php artisan migrate:fresh --seed`, remet tout à zéro avant la soutenance.

---

## 9. Sécurité : récapitulatif pour l'oral

| Risque | Protection | Où | Lien avec le cours |
|---|---|---|---|
| Injection SQL | Eloquent et Query Builder (requêtes préparées PDO), `?` dans `orderByRaw` | partout | inverse de PHP_8 p.29 et du TP2 `MySQLBDD` |
| XSS | `{{ }}` échappe ; pas de `{!! !!}` sauf `nl2br(e(…))` ; liens laissés en texte | vues | `htmlspecialchars` du TP1 |
| Réinitialisation de mot de passe | jeton haché, expirant après 60 min, à usage unique ; même réponse que l'email existe ou non ; `throttle` | `PasswordResetController` | hors cours (§6.2 bis) |
| Comptes jetables | email vérifié (lien **signé**) exigé pour créer, s'inscrire, commenter | middleware `verified` | hors cours (§6.2 bis) |
| Élévation de droits | `is_admin` absent de toute validation, donc jamais assignable par formulaire | `User`, Gate `admin` | workshop (`$fillable`) |
| CSRF | `@csrf` dans tous les formulaires ; déconnexion en POST | vues | cours Laravel |
| Mots de passe | cast `hashed` (bcrypt) ; `current_password` pour les actions sensibles | `User`, profil | `password_hash` du TP1 |
| Fixation de session | `session()->regenerate()` à la connexion ; `invalidate()` et `regenerateToken()` à la déconnexion | `SessionController` | sessions PHP_8 p.20-22 |
| Accès non autorisé | `Gate::authorize` dans **chaque** action sensible, `@can` dans les vues, middleware `auth` | contrôleurs | cours p.47-50 |
| Mass assignment | `$fillable` ; `user_id` et `status` jamais pris dans la requête | modèles | workshop |
| Données confidentielles | adresse et participants derrière la Gate `view-event-details` | `show` | sujet §2 |
| Concurrence | transaction et `lockForUpdate`, plus la contrainte unique | `RegistrationController` | hors cours, justifié en §6.8 |
| Volume abusif | 52 occurrences maximum par série, `max:` sur les champs texte | validation | — |

**Point important à dire à l'oral.** `user_id`, `status` et `registrations_closed` ne figurent **pas** dans les règles de validation des formulaires, donc pas dans `$validated`. Le contrôleur les fixe lui-même (`$request->user()->hostedEvents()->create(...)`). Un utilisateur ne peut donc pas créer un évènement au nom d'un autre, même en modifiant le HTML.

---

## 10. Fonctionnalités complémentaires

On les fait dans l'ordre du sujet, une fois tout le reste terminé.

1. **Tâches.**
   - Table `tasks` : `event_id`, `registration_id` (nullable), `label`.
   - `TaskController` : `store` et `destroy` pour l'hôte, `PATCH /tasks/{task}/assign` pour l'attribuer.
   - Coût faible.
2. **Amis.**
   - Table `friendships` : `user_id`, `friend_id`, `status` (pending ou accepted), avec `unique(user_id, friend_id)`.
   - Relation de l'utilisateur vers lui-même, avec `belongsToMany(User::class, 'friendships', 'user_id', 'friend_id')`.
   - Sur l'accueil, les évènements des amis sont mis en avant.
3. **Discussion de groupe.**
   - Table `messages` : `event_id`, `user_id`, `body`. Colonne `chat_closed_at` sur `events`.
   - La discussion est fermée si `chat_closed_at` est renseigné **ou** si `endsAt()` remonte à plus d'un an. Ce dernier cas est **calculé**, toujours sans cron, avec un message d'information.
   - Le rafraîchissement est manuel : le temps réel demanderait Reverb, qui est hors cours.
4. **Messagerie entre amis.**
   - Table `direct_messages` : `sender_id`, `recipient_id`, `body`, `read_at`.
   - Gate : les deux utilisateurs doivent être amis acceptés.
5. **Suggestions et alertes « même jeu ».**
   - Suggestions : requête sur les utilisateurs ayant participé aux mêmes `game_id`.
   - Alertes : affichées à la connexion, pas d'email.
6. **Carte.** Elle demande des coordonnées (géocodage) et une bibliothèque JS (Leaflet). C'est hors cours : on la fait en dernier, ou pas du tout.
7. **Emails d'information, avec consentement** (idée de l'équipe, en plus du sujet ; à faire après les points 1 à 6).
   - **Ce que c'est.** Un inscrit reçoit un email quand un évènement auquel il participe est **annulé** ou **modifié** (date, heure, ville ou adresse), **seulement s'il a accepté** de recevoir ces emails.
   - **Consentement.**
     - Colonne `users.notify_by_email` (booléen, **`false` par défaut**).
     - Une case « Recevoir par email les annulations et modifications de mes évènements », **non cochée par défaut**, dans le formulaire d'inscription au site et dans le profil.
     - **Pourquoi un accord explicite.** C'est la demande de l'équipe, et c'est aussi ce qu'attend le RGPD pour des emails qui ne sont pas indispensables au service. Le mail de vérification et celui du mot de passe oublié, eux, restent envoyés à tous : l'utilisateur les déclenche lui-même.
     - Chaque email contient un lien **« Ne plus recevoir ces emails »**. C'est une route signée (`URL::signedRoute`, comme la vérification d'email) qui remet `notify_by_email` à `false` **sans avoir à se connecter**.
     - L'anonymisation d'un compte (§6.3) remet aussi `notify_by_email` à `false`.
   - **Mise en œuvre.** Les **notifications** Laravel (`php artisan make:notification EventCancelled`, `EventUpdated`) : c'est le mécanisme qu'utilisent déjà le mot de passe oublié et la vérification d'email.
     ```php
     public function via(User $notifiable): array
     {
         return $notifiable->notify_by_email ? ['mail'] : [];   // aucun envoi sans consentement
     }
     ```
     - **Destinataires** : les inscrits **qui ont une place** (`COUNTED_STATUSES`). Les demandes en attente sont prévenues seulement si l'on décide de les inclure (à trancher le moment venu).
     - **« Modifié » = changement utile.** On compare avant et après avec `$event->wasChanged(['city', 'address'])`, plus les dates des séances. Corriger une faute dans la description n'envoie rien.
     - **Après la transaction.** L'envoi se fait **une fois la transaction validée** (`DB::afterCommit()` ou la propriété `$afterCommit` de la notification). Sinon, un email pourrait annoncer une annulation que la base a finalement refusée.
     - **Série.** Annuler ou décaler toute une série (§6.6) envoie **un seul email par personne**, qui liste les dates concernées, et non un email par date.
   - **Ce que cela demandera à ce moment-là.**
     - Passer de `log` à un vrai envoi (Mailpit pour tester, un SMTP pour de vrai), en changeant seulement `.env`.
     - Probablement une **file d'attente** (`ShouldQueue` et `php artisan queue:work`), pour ne pas faire attendre l'hôte pendant l'envoi de 20 emails. C'est hors cours, à justifier.
   - **Variante sans email.** Le même objet Notification peut aussi utiliser le canal `database`. On obtient alors une page « Mes notifications » sur le site, pour tous, sans consentement à demander. Les deux canaux peuvent coexister (`['database', 'mail']`).

---

## 11. Organisation à trois et Git

1. **Ensemble, en premier (jour 1).**
   - Migrations, modèles, relations, constantes, factories et seeders.
   - Le layout.
   - Le squelette de `routes/web.php` avec les blocs commentés de chacun.
   - Tout le reste dépend de ces fichiers.
2. **Découpage vertical** (une branche par personne) :
   - **A : comptes et mise en page.** Register, login, logout, **mot de passe oublié, vérification d'email**, profil, anonymisation, layout et composants Blade, messages de validation en français.
   - **B : évènements.** CRUD, séances, série (aperçu, modification et annulation « une date ou toute la série »), annulation et suppression, catalogue et filtres, accueil, **jeu libre et demandes d'ajout avec la page administrateur**.
   - **C : inscriptions et échanges.** Inscription avec verrou, désinscription, gestion par l'hôte, commentaires, « Mes évènements », « Mes inscriptions ».
3. **Ordre de fusion convenu : A, puis B, puis C**, car C dépend des pages évènement de B.
   - Les conflits se concentrent sur `routes/web.php` (d'où les blocs réservés) et sur les migrations.
   - Toute nouvelle migration est **un nouveau fichier**. On ne modifie jamais une migration déjà fusionnée.
4. **Avant chaque fusion :** `php artisan migrate:fresh --seed`, `php artisan test`, puis un tour des scénarios du `DemoSeeder`.
5. **Chacun écrit les tests de sa partie** (§13), en même temps que le code.

> Ce document n'a pas été commité ni poussé. Décidez entre vous s'il va dans le dépôt.

---

## 12. Décisions et points encore ouverts

### 12.1 Décisions prises (relecture du 22/12/2026)

| # | Question | Décision | Où |
|---|---|---|---|
| 1 | Routes nommées ou URL en dur ? | **nommées**, `route()` partout | §5.1 |
| 2 | Lien d'un salon ? | **dans la description, non cliquable** ; pas de colonne `info_url` | §2.7 |
| 3 | « Recherche par nom » ? | **titre ou nom du jeu** (liste ou nom libre) | §6.4 |
| 4 | Jeu absent de la liste ? | **nom libre sur l'évènement + demande d'ajout traitée par un administrateur** | §6.14 |
| 5 | L'alerte « minimum non atteint » disparaît-elle si l'hôte maintient ? | **non, elle reste** | §6.10 |
| 6 | Réinscription après un refus ? | **interdite** | §2.5 |
| 7 | Désinscription d'une partie ponctuelle ou régulière ? | **même délai de 2 jours que les campagnes** | §6.9 |
| 8 | Commenter sans être inscrit ? | **oui** | §6.11 |
| 9 | Messages de validation en français ? | **fichier `lang/fr` pour les messages génériques, 3ᵉ argument pour les messages métier** | §0.2 |
| 10 | Tests automatisés ? | **oui**, PHPUnit, pour le développement | §13 |
| 11 | Authentification ? | **manuelle, aucun kit** | §6.2 |
| 12 | Mot de passe oublié, vérification d'email ? | **à faire** | §6.2 bis |
| 13 | Série : modifier ou annuler une date ou toute la série ? | **les deux** | §6.6 |
| 14 | L'hôte peut-il supprimer un commentaire ? | **oui** | §6.11 |

### 12.2 Décisions de la deuxième relecture

| # | Question | Décision | Où |
|---|---|---|---|
| A | `pending` bloque-t-il la suppression ? | **non** : un hôte peut supprimer tant qu'il n'a accepté personne | §2.4, §6.7 |
| B | Qui est administrateur ? | **un compte dédié**, créé par `AdminSeeder` à partir de `.env` | §4.1 |
| C | L'administrateur a-t-il d'autres droits ? | **non, pour l'instant** | §4.1 |
| D | « Toute la série » inclut-elle les dates passées ? | **non**, seulement les dates à venir non annulées | §6.6 |
| E | Changer le jour de toute une série ? | **oui, décalage de N jours** appliqué à toutes les dates à venir | §6.6 |
| F | Supprimer une série avec des inscrits ? | **refusé**, message d'erreur listant les dates à venir qui ont des inscrits | §6.6 |
| G | Email vérifié exigé pour se connecter ? | **non** ; exigé pour créer, s'inscrire, commenter, demander un jeu | §4.2 |

### 12.3 Décision de la troisième relecture

| # | Question | Décision | Où |
|---|---|---|---|
| H | Comment « recevoir » les emails ? | **`log` uniquement pour l'instant** (développement et soutenance) | §6.2 bis |
| I | Emails d'information (annulation, modification) ? | **fonctionnalité possible plus tard**, seulement pour les utilisateurs qui l'acceptent (`notify_by_email`, `false` par défaut) | §10, point 7 |

Il n'y a plus de point ouvert.

---

## 13. Tests automatisés

### 13.1 Les tests sont-ils dans le cours ?

**Non.** Aucun des supports (Laravel 13, workshop, PHP 8, PHP orienté objet, énoncés de TP) ne parle de tests automatisés, de PHPUnit ou de Pest.

**Mais tout projet Laravel les contient déjà.** `laravel new` crée un dossier `tests/` (`Feature/ExampleTest.php`, `Unit/ExampleTest.php`), un `phpunit.xml` et la commande `php artisan test`. Le TP3 avait aussi des tests, venus du kit.

### 13.2 Ce que l'enseignant verra s'il ouvre le dépôt

- Des tests dans `tests/` sont un **signe de sérieux**, pas une faute : ils prouvent que les règles du sujet ont été vérifiées. Rien n'oblige à les présenter à l'oral.
- **Le seul risque** est de ne pas savoir les expliquer si on vous les montre. Chaque membre doit pouvoir lire les tests de **sa** partie : ils sont courts, et chaque test décrit une règle du sujet en une phrase.
- **Conseil.** Une ligne dans le `README` suffit : « Des tests automatisés (PHPUnit, hors cours) vérifient les règles métier : `php artisan test`. » Elle montre que vous savez ce qui sort du cours, comme ailleurs dans ce document. Ne pas les cacher : un dépôt qui en contient sans les mentionner donne une impression moins nette qu'un dépôt qui les assume.

### 13.3 Choix techniques

- **PHPUnit**, déjà installé par Laravel, en **classes** (`class EventDeletionTest extends TestCase`), comme les tests du TP3. Pest est une autre syntaxe ; il n'apporte rien ici.
- **Base de test MySQL séparée** (`rencontres_jeux_test`), déclarée dans `phpunit.xml` :
  ```xml
  <env name="DB_CONNECTION" value="mysql"/>
  <env name="DB_DATABASE" value="rencontres_jeux_test"/>
  ```
  Par défaut, `phpunit.xml` utilise SQLite en mémoire. On le remplace, pour trois raisons :
  1. le cours impose MySQL ;
  2. SQLite **ignore** `lockForUpdate()` ;
  3. les collations diffèrent (comparaison de villes sans casse).

  La base de développement n'est jamais touchée par les tests.
- **`use RefreshDatabase;`** dans chaque classe : chaque test part d'une base vide, remplie par les **factories** déjà écrites pour le seeder (aucun travail en double).
- **Le temps est contrôlé**, avec `$this->travelTo(...)` ou `Carbon::setTestNow(...)` : on teste « 2 jours avant » sans attendre deux jours.
- **Pas de test de concurrence réelle.** Deux requêtes simultanées sont très difficiles à reproduire dans PHPUnit. On teste la **règle** (complet, donc refus), et le verrou s'explique à l'oral (§6.8).
- **Les emails ne partent pas** : `Notification::fake()` vérifie qu'un mail **aurait** été envoyé, sans rien envoyer.

### 13.4 Liste des tests (un fichier par règle du sujet)

| Fichier | Ce qu'il vérifie | Membre |
|---|---|---|
| `Unit/GenerateSeriesTest` | hebdomadaire, toutes les 2 semaines, 2ᵉ mardi, dernier vendredi, mois sans 5ᵉ mardi sauté, plafond de 52 | B |
| `Feature/AuthTest` | inscription (mot de passe haché), connexion, mauvais mot de passe, déconnexion | A |
| `Feature/PasswordResetTest` | lien envoyé (`Notification::fake`), même réponse pour un email inconnu, réinitialisation avec jeton valide | A |
| `Feature/EmailVerificationTest` | compte non vérifié redirigé depuis `/events/create`, lien signé valide, lien altéré refusé | A |
| `Feature/AccountDeletionTest` | évènements à venir annulés, inscriptions supprimées, nom anonymisé, connexion impossible ensuite | A |
| `Feature/EventAuthorizationTest` | un autre utilisateur reçoit 403 sur `edit`, `update`, `cancel`, `destroy` ; un visiteur est redirigé vers `login` | B |
| `Feature/EventDeletionTest` | suppression refusée avec un inscrit accepté ; autorisée avec seulement `pending`, `refused` ou `withdrawn` | B |
| `Feature/SeriesUpdateTest` | `scope=one` ne touche qu'une date ; `scope=series` ignore les dates passées et annulées ; décalage de N jours appliqué à toutes les dates ; décalage refusé s'il tombe dans le passé ; un maximum trop bas annule toute la modification ; suppression de série refusée avec la liste des dates qui ont des inscrits | B |
| `Feature/CatalogueTest` | annulés et passés masqués ; recherche par titre et par nom de jeu ; filtres combinés avec la recherche (piège du `OR`, §6.4) ; ma ville en premier | B |
| `Feature/GameRequestTest` | nom libre enregistré ; demande créée une seule fois ; un non-administrateur reçoit 403 ; la validation rattache les évènements ; `AdminSeeder` crée bien le compte dédié | B |
| `Feature/RegistrationTest` | acceptation automatique, demande en attente en mode manuel, refus si complet, refus si fermé, refus de l'hôte, refus après un refus | C |
| `Feature/WithdrawalTest` | libre à J-3 ; `withdrawal_requested` à J-1 ; `pending` libre à tout moment ; l'hôte retire | C |
| `Feature/PrivateDetailsTest` | adresse et participants invisibles pour un visiteur, une demande en attente et un refusé ; visibles pour l'hôte et un accepté | C |
| `Feature/CommentTest` | commentaire d'un non-inscrit ; suppression par l'auteur et par l'hôte ; 403 pour un tiers | C |

Exemple, pour montrer le style :

```php
class WithdrawalTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_inscrit_accepte_doit_demander_a_l_hote_a_moins_de_deux_jours(): void
    {
        $event = Event::factory()->oneShot()->startingAt(now()->addDay())->create();
        $player = User::factory()->create();
        $registration = Registration::factory()->accepted()->for($event)->for($player)->create();

        $this->actingAs($player)
             ->patch(route('registrations.withdraw', $registration))
             ->assertRedirect();

        $this->assertSame(Registration::STATUS_WITHDRAWAL_REQUESTED, $registration->fresh()->status);
    }
}
```

- **Noms en français** (`test_un_inscrit_accepte_...`) : le rapport de `php artisan test` se lit alors comme la liste des règles du sujet.
- **Les routes nommées** servent aussi ici : changer une URL ne casse pas les tests.
- **Pour l'oral.** Si vous ne parlez pas des tests, la démonstration suit les scénarios du `DemoSeeder` (§8). Ce sont les mêmes règles : les tests garantissent que la démonstration ne réserve pas de surprise.
