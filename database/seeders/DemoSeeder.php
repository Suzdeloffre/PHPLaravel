<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Event;
use App\Models\EventSession;
use App\Models\Game;
use App\Models\GameRequest;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Comptes connus et un scénario par règle à montrer à l'oral (§8). */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $host = $this->account('hote@example.com', 'Hélène Hôte', 'Besançon');
        $player = $this->account('joueur@example.com', 'Julien Joueur', 'Besançon');
        $this->account('nouveau@example.com', 'Nina Nouvelle', 'Belfort');
        $this->account('nonverifie@example.com', 'Victor Nonvérifié', 'Dijon', verified: false);

        $others = User::factory(6)->create();
        $game = fn (string $name) => Game::firstOrCreate(['name' => $name])->id;

        // Partie complète (6/6) : bouton désactivé.
        $full = $this->event($host, ['title' => 'Soirée Catan complète', 'game_id' => $game('Catan'), 'max_players' => 6], 'oneShot', now()->addDays(7));
        $this->register($full, $others->take(5)->push($player));

        // Partie sous le minimum : alerte.
        $below = $this->event($host, ['title' => 'Initiation à Pathfinder', 'game_id' => $game('Pathfinder 2e'), 'min_players' => 4, 'max_players' => 6], 'oneShot', now()->addDays(12));
        $this->register($below, collect([$others[0]]));

        // Campagne dans 1 jour : désinscription sur demande.
        $soon = $this->event($host, ['title' => 'Les Masques de Nyarlathotep', 'game_id' => $game("L'Appel de Cthulhu")], 'campaign', now()->addDay()->setTime(20, 0));
        $this->register($soon, collect([$player, $others[1], $others[2]]));

        // Campagne dans 10 jours : désinscription libre.
        $later = $this->event($host, ['title' => 'La Mine perdue de Phandelver', 'game_id' => $game('Donjons & Dragons 5e')], 'campaign', now()->addDays(10)->setTime(19, 30));
        $this->register($later, collect([$player, $others[3]]));

        // Évènement annulé où joueur est inscrit : bannière.
        $cancelled = $this->event($host, ['title' => 'Tournoi de Codenames', 'game_id' => $game('Codenames')], 'oneShot', now()->addDays(5), cancelled: true);
        $this->register($cancelled, collect([$player, $others[4]]));

        // Évènements passés : historique grisé.
        $past1 = $this->event($host, ['title' => 'Soirée Dixit', 'game_id' => $game('Dixit')], 'oneShot', now()->subDays(14)->setTime(19, 0));
        $this->register($past1, collect([$player, $others[0], $others[1]]));
        $past2 = $this->event($others[2], ['title' => 'Découverte de 7 Wonders', 'game_id' => $game('7 Wonders')], 'oneShot', now()->subDays(30)->setTime(18, 0));
        $this->register($past2, collect([$player]));

        // Série de rencontres régulières, le lundi au CROUS, dont une date modifiée seule.
        $this->mondaySeries($host, $game('Les Aventuriers du Rail'), $player);

        // Salon avec un lien dans la description.
        Event::factory()->convention()->for($others[5], 'host')->startingAt(now()->addDays(20)->setTime(10, 0))->create([
            'title' => 'Festival du jeu de Dijon',
            'game_id' => null,
            'game_label' => 'Tous jeux',
            'city' => 'Dijon',
            'address' => 'Parc des expositions, 3 boulevard de Champagne',
            'description' => "Deux jours de jeux de société et de rôle, entrée libre.\nProgramme : https://www.example.org/festival-dijon",
        ]);

        // Jeu noté librement + demande d'ajout en attente (démo administrateur).
        $this->event($host, ['title' => 'Partie de Brindlewood Bay', 'game_id' => null, 'game_label' => 'Brindlewood Bay'], 'oneShot', now()->addDays(15));
        GameRequest::factory()->for($host)->create(['name' => 'Brindlewood Bay']);

        // Acceptation manuelle avec 2 demandes en attente.
        $manual = $this->event($host, ['title' => 'One-shot Vampire sur sélection', 'game_id' => $game('Vampire : la Mascarade')], 'oneShot', now()->addDays(9), manual: true);
        $this->register($manual, collect([$others[3], $others[4]]), Registration::STATUS_PENDING);
        $this->register($manual, collect([$others[5]]));

        // Quelques commentaires.
        Comment::factory()->for($full)->for($player)->create(['body' => "J'apporte l'extension Marins, si ça vous dit !"]);
        Comment::factory()->for($full)->for($host)->create(['body' => 'Parfait, on la testera en deuxième partie.']);
        Comment::factory()->for($soon)->for($others[1])->create(['body' => 'Faut-il créer son personnage avant la première séance ?']);
        Comment::factory()->for($below)->for($others[0])->create(['body' => 'Parlez-en autour de vous, il manque encore des joueurs.']);
    }

    private function account(string $email, string $name, string $city, bool $verified = true): User
    {
        $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => 'password', 'city' => $city]);
        $user->forceFill(['email_verified_at' => $verified ? now() : null])->save();

        return $user;
    }

    private function event(User $host, array $attributes, string $state, $start, bool $cancelled = false, bool $manual = false): Event
    {
        $factory = Event::factory()->{$state}()->for($host, 'host')->startingAt($start);
        $factory = $cancelled ? $factory->cancelled() : $factory;
        $factory = $manual ? $factory->manual() : $factory;

        return $factory->create(['city' => $host->city] + $attributes);
    }

    private function register(Event $event, Collection $users, string $status = Registration::STATUS_ACCEPTED): void
    {
        foreach ($users as $user) {
            Registration::factory()->for($event)->for($user)->create(['status' => $status]);
        }
    }

    private function mondaySeries(User $host, int $gameId, User $player): void
    {
        $seriesId = (string) Str::uuid();
        $first = now()->next('Monday')->setTime(18, 30);
        $dates = Event::generateSeries($first, $first->copy()->addWeeks(7), Event::FREQ_WEEKLY);

        foreach ($dates as $i => $date) {
            $modified = $i === 2;   // une date déjà modifiée seule (scope=one)
            $start = $modified ? $date->copy()->setTime(19, 30) : $date;

            $event = Event::factory()->regular()->for($host, 'host')
                ->has(EventSession::factory()->state(['starts_at' => $start, 'ends_at' => $start->copy()->addHours(3)]), 'sessions')
                ->create([
                    'series_id' => $seriesId,
                    'game_id' => $gameId,
                    'title' => $modified ? 'Jeux du lundi au CROUS (spéciale Noël)' : 'Jeux du lundi au CROUS',
                    'description' => 'Rencontre ouverte à tous chaque lundi soir : on apporte ses jeux, on découvre ceux des autres.',
                    'city' => 'Besançon',
                    'address' => $modified ? 'CROUS, salle polyvalente (exceptionnellement)' : 'CROUS, cafétéria du campus de la Bouloie',
                ]);

            if ($i < 3) {
                $this->register($event, collect([$player]));
            }
        }
    }
}
