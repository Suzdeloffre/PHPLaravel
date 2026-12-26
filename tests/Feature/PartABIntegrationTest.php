<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\GameRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Vérifie l'intégration entre la partie A (comptes, profil, layout) et la partie B (évènements, catalogue, admin).
 */
class PartABIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Vérifie que l'inscription avec une ville redirige vers le catalogue et trie cette ville en premier.
     */
    public function test_inscription_avec_ville_redirige_vers_catalogue_trie_par_ville(): void
    {
        $otherCityEvent = Event::factory()->startingAt(now()->addDays(2))->create([
            'title' => 'Soirée à Dijon',
            'city' => 'Dijon',
        ]);
        $myCityEvent = Event::factory()->startingAt(now()->addDays(10))->create([
            'title' => 'Soirée à Montbéliard',
            'city' => 'Montbéliard',
        ]);

        $this->post(route('register.store'), [
            'name' => 'Claire Joueuse',
            'email' => 'claire@example.com',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'city' => 'Montbéliard',
        ])->assertRedirect(route('events.index'));

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSeeInOrder([$myCityEvent->title, $otherCityEvent->title]);
    }

    /**
     * Vérifie que modifier sa ville dans le profil met immédiatement à jour le tri du catalogue et de l'accueil.
     */
    public function test_modification_ville_profil_met_a_jour_le_tri_du_catalogue(): void
    {
        $user = User::factory()->create(['city' => 'Dijon']);
        $dijonEvent = Event::factory()->startingAt(now()->addDays(3))->create([
            'title' => 'Partie Dijon',
            'city' => 'Dijon',
        ]);
        $belfortEvent = Event::factory()->startingAt(now()->addDays(8))->create([
            'title' => 'Partie Belfort',
            'city' => 'Belfort',
        ]);

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'city' => 'Belfort',
        ])->assertRedirect(route('profile.edit'));

        $this->actingAs($user->fresh())->get(route('events.index'))
            ->assertOk()
            ->assertSeeInOrder([$belfortEvent->title, $dijonEvent->title]);
    }

    /**
     * Vérifie que la suppression du compte d'un hôte masque ses évènements du catalogue, les affiche annulés sur show,
     * anonymise son nom et supprime ses demandes de jeux en attente.
     */
    public function test_suppression_compte_hote_impacte_catalogue_fiche_et_demandes_de_jeux(): void
    {
        $host = User::factory()->create(['name' => 'Marc Organisateur']);
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->for($host, 'host')->create([
            'title' => 'Soirée de Marc',
            'game_id' => null,
            'game_label' => 'Jeu Rare',
        ]);
        GameRequest::factory()->for($host)->create(['name' => 'Jeu Rare']);

        $this->actingAs($host)->delete(route('profile.destroy'), [
            'password' => 'password',
        ])->assertRedirect(route('home'));

        // L'évènement annulé n'apparaît plus dans le catalogue.
        $this->get(route('events.index'))
            ->assertOk()
            ->assertDontSee('Soirée de Marc');

        // Il reste consultable par lien direct avec bannière d'annulation et nom anonymisé.
        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Cet évènement a été annulé.')
            ->assertSee('Utilisateur supprimé')
            ->assertDontSee('Marc Organisateur');

        // La demande de jeu en attente a disparu de la page admin.
        $this->actingAs($admin)->get(route('admin.game-requests.index'))
            ->assertOk()
            ->assertDontSee('Jeu Rare');
    }

    /**
     * Vérifie que le layout affiche le compteur de demandes de jeux en attente uniquement pour l'administrateur.
     */
    public function test_badge_demandes_de_jeux_dans_navigation_pour_admin_seulement(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['is_admin' => false]);
        GameRequest::factory()->count(2)->create(['status' => GameRequest::STATUS_PENDING]);
        GameRequest::factory()->approved()->create();

        $this->actingAs($admin)->get(route('events.index'))
            ->assertOk()
            ->assertSee('Demandes de jeux')
            ->assertSee('>2</span>', false);

        $this->actingAs($user)->get(route('events.index'))
            ->assertOk()
            ->assertDontSee('Demandes de jeux');
    }

    /**
     * Vérifie que les cartes d'évènements affichent le nom d'un jeu libre et formatent correctement un salon.
     */
    public function test_carte_evenement_affiche_jeu_libre_et_salon_sans_compteur_vide(): void
    {
        Event::factory()->create([
            'title' => 'Soirée Indé',
            'game_id' => null,
            'game_label' => 'Mausritter',
        ]);
        Event::factory()->convention()->create([
            'title' => 'Grand Salon',
            'game_id' => null,
            'game_label' => null,
        ]);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('Mausritter')
            ->assertSee('Grand Salon')
            ->assertDontSee('0/ joueurs');
    }
}
