<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventSession;
use App\Models\Game;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Vérifie le catalogue, les filtres, la recherche, le tri par ville et l'accueil (§6.4, §6.13, §13.4).
 */
class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Vérifie que les évènements annulés et passés sont masqués par défaut, et que include_past affiche les passés.
     */
    public function test_annules_et_passes_sont_masques_par_defaut(): void
    {
        $upcoming = Event::factory()->create(['title' => 'Partie à venir']);
        $cancelled = Event::factory()->cancelled()->create(['title' => 'Partie annulée']);
        $past = Event::factory()->has(EventSession::factory()->past(), 'sessions')->create(['title' => 'Partie passée']);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee($upcoming->title)
            ->assertDontSee($cancelled->title)
            ->assertDontSee($past->title);

        $this->get(route('events.index', ['include_past' => 1]))
            ->assertOk()
            ->assertSee($upcoming->title)
            ->assertSee($past->title)
            ->assertDontSee($cancelled->title);
    }

    /**
     * Vérifie que la recherche texte trouve par titre, par nom de jeu en liste et par jeu noté librement.
     */
    public function test_recherche_par_titre_jeu_de_la_liste_et_jeu_libre(): void
    {
        $catan = Game::factory()->create(['name' => 'Catan']);
        $otherGame = Game::factory()->create(['name' => 'Dixit']);

        $byTitle = Event::factory()->for($otherGame)->create(['title' => 'Tournoi Catan d\'hiver']);
        $byGame = Event::factory()->for($catan)->create(['title' => 'Soirée du jeudi']);
        $byLabel = Event::factory()->create(['title' => 'Découverte indie', 'game_id' => null, 'game_label' => 'Catan Junior']);
        $unrelated = Event::factory()->for($otherGame)->create(['title' => 'Soirée calme']);

        $this->get(route('events.index', ['q' => 'Catan']))
            ->assertOk()
            ->assertSee($byTitle->title)
            ->assertSee($byGame->title)
            ->assertSee($byLabel->title)
            ->assertDontSee($unrelated->title);
    }

    /**
     * Vérifie le piège du OR (§6.4) : un évènement annulé ou d'une autre ville qui matche q ne doit pas réapparaître.
     */
    public function test_filtres_combines_avec_recherche_respectent_le_groupement_sql(): void
    {
        $catan = Game::factory()->create(['name' => 'Catan']);

        $match = Event::factory()->for($catan)->create(['title' => 'Soirée Besançon', 'city' => 'Besançon']);
        $wrongCity = Event::factory()->for($catan)->create(['title' => 'Soirée Dijon', 'city' => 'Dijon']);
        $cancelledMatch = Event::factory()->cancelled()->for($catan)->create(['title' => 'Annulée Besançon', 'city' => 'Besançon']);

        $this->get(route('events.index', ['q' => 'Catan', 'city' => 'Besançon']))
            ->assertOk()
            ->assertSee($match->title)
            ->assertDontSee($wrongCity->title)
            ->assertDontSee($cancelledMatch->title);
    }

    /**
     * Vérifie les filtres par jeu, type et date.
     */
    public function test_filtres_par_jeu_type_et_date(): void
    {
        $gameA = Game::factory()->create(['name' => 'Root']);
        $gameB = Game::factory()->create(['name' => '7 Wonders']);
        $targetDate = now()->addDays(15)->setTime(19, 0);

        $expected = Event::factory()->campaign()->for($gameA)->startingAt($targetDate)->create(['title' => 'Campagne Root']);
        $otherType = Event::factory()->oneShot()->for($gameA)->startingAt($targetDate)->create(['title' => 'One-shot Root']);
        $otherGame = Event::factory()->campaign()->for($gameB)->startingAt($targetDate)->create(['title' => 'Campagne 7W']);
        $otherDate = Event::factory()->campaign()->for($gameA)->startingAt(now()->addDays(25))->create(['title' => 'Root plus tard']);

        $this->get(route('events.index', [
            'game_id' => $gameA->id,
            'type' => Event::TYPE_CAMPAIGN,
            'date' => $targetDate->toDateString(),
        ]))
            ->assertOk()
            ->assertSee($expected->title)
            ->assertDontSee($otherType->title)
            ->assertDontSee($otherGame->title)
            ->assertDontSee($otherDate->title);
    }

    /**
     * Vérifie que les évènements de la ville de l'utilisateur connecté sont proposés en premier.
     */
    public function test_les_evenements_de_la_ville_de_l_utilisateur_sont_proposes_en_premier(): void
    {
        $user = User::factory()->create(['city' => 'Belfort']);

        $soonerOtherCity = Event::factory()->startingAt(now()->addDays(2))->create([
            'title' => 'Plus tôt à Dijon',
            'city' => 'Dijon',
        ]);
        $laterMyCity = Event::factory()->startingAt(now()->addDays(10))->create([
            'title' => 'Plus tard à Belfort',
            'city' => 'Belfort',
        ]);

        $this->actingAs($user)
            ->get(route('events.index'))
            ->assertOk()
            ->assertSeeInOrder([$laterMyCity->title, $soonerOtherCity->title]);
    }

    /**
     * Vérifie que l'accueil affiche les 6 prochains évènements (ville en premier) et les prochains salons.
     */
    public function test_accueil_affiche_les_prochains_evenements_et_salons(): void
    {
        $user = User::factory()->create(['city' => 'Besançon']);
        Event::factory()->count(8)->create(['city' => 'Dijon']);
        $local = Event::factory()->startingAt(now()->addDays(30))->create(['title' => 'Local Besançon', 'city' => 'Besançon']);
        $convention = Event::factory()->convention()->startingAt(now()->addDays(20))->create(['title' => 'Salon du Jeu']);

        $response = $this->actingAs($user)->get(route('home'))->assertOk();
        $response->assertViewHas('events', fn ($events) => $events->count() === 6 && $events->first()->is($local));
        $response->assertViewHas('conventions', fn ($conventions) => $conventions->contains('id', $convention->id));
        $response->assertSee($convention->title);
    }
}
