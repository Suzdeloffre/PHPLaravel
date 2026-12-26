<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Game;
use App\Models\GameRequest;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Vérifie les jeux notés librement, les demandes d'ajout et l'interface administrateur (§6.14, §13.4).
 */
class GameRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Vérifie que le nom libre est enregistré et que la demande d'ajout n'est créée qu'une seule fois.
     */
    public function test_nom_libre_enregistre_et_demande_creee_une_seule_fois(): void
    {
        $host = User::factory()->create();
        $payload = [
            'title' => 'Partie découverte',
            'description' => 'Un jeu indépendant.',
            'type' => Event::TYPE_ONE_SHOT,
            'game_label' => 'Brindlewood Bay',
            'request_game' => 1,
            'city' => 'Besançon',
            'acceptance_mode' => Event::MODE_AUTO,
            'min_players' => 2,
            'max_players' => 5,
            'starts_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
        ];

        $this->actingAs($host)->post(route('events.store'), $payload)->assertRedirect();
        $this->actingAs($host)->post(route('events.store'), $payload)->assertRedirect();

        $this->assertSame(2, Event::whereNull('game_id')->where('game_label', 'Brindlewood Bay')->count());
        $this->assertSame(1, GameRequest::where('name', 'Brindlewood Bay')->where('status', GameRequest::STATUS_PENDING)->count());
    }

    /**
     * Vérifie qu'on ne peut pas renseigner à la fois game_id et game_label.
     */
    public function test_game_id_et_game_label_sont_mutuellement_exclusifs(): void
    {
        $host = User::factory()->create();
        $game = Game::factory()->create(['name' => 'Catan']);

        $this->actingAs($host)->post(route('events.store'), [
            'title' => 'Double jeu',
            'description' => 'Test.',
            'type' => Event::TYPE_ONE_SHOT,
            'game_id' => $game->id,
            'game_label' => 'Autre jeu',
            'city' => 'Besançon',
            'acceptance_mode' => Event::MODE_AUTO,
            'min_players' => 2,
            'max_players' => 5,
            'starts_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('game_label');
    }

    /**
     * Vérifie qu'un non-administrateur reçoit 403 sur les routes d'administration des demandes de jeux.
     */
    public function test_un_non_administrateur_recoit_403(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $gameRequest = GameRequest::factory()->create();

        $this->actingAs($user)->get(route('admin.game-requests.index'))->assertForbidden();
        $this->actingAs($user)->patch(route('admin.game-requests.approve', $gameRequest))->assertForbidden();
        $this->actingAs($user)->patch(route('admin.game-requests.reject', $gameRequest))->assertForbidden();
    }

    /**
     * Vérifie que la validation par un administrateur crée le jeu (avec correction possible) et rattache les évènements.
     */
    public function test_validation_cree_le_jeu_et_rattache_les_evenements(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create(['game_id' => null, 'game_label' => 'catane']);
        $gameRequest = GameRequest::factory()->create(['name' => 'catane']);

        $this->actingAs($admin)
            ->patch(route('admin.game-requests.approve', $gameRequest), ['name' => 'Catan'])
            ->assertRedirect(route('admin.game-requests.index'));

        $game = Game::where('name', 'Catan')->first();
        $this->assertNotNull($game);
        $this->assertSame($game->id, $event->fresh()->game_id);
        $this->assertNull($event->fresh()->game_label);
        $this->assertSame(GameRequest::STATUS_APPROVED, $gameRequest->fresh()->status);
    }

    /**
     * Vérifie que l'administrateur peut rattacher une demande à un jeu déjà présent dans la liste.
     */
    public function test_validation_avec_jeu_existant_evite_les_doublons(): void
    {
        $admin = User::factory()->admin()->create();
        $existing = Game::factory()->create(['name' => 'Catan']);
        $event = Event::factory()->create(['game_id' => null, 'game_label' => 'Colons de Catane']);
        $gameRequest = GameRequest::factory()->create(['name' => 'Colons de Catane']);

        $this->actingAs($admin)
            ->patch(route('admin.game-requests.approve', $gameRequest), ['existing_game_id' => $existing->id])
            ->assertRedirect(route('admin.game-requests.index'));

        $this->assertSame(1, Game::count());
        $this->assertSame($existing->id, $event->fresh()->game_id);
        $this->assertNull($event->fresh()->game_label);
    }

    /**
     * Vérifie que le refus passe la demande à rejected sans modifier les évènements existants.
     */
    public function test_refus_conserve_le_nom_libre_sur_l_evenement(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create(['game_id' => null, 'game_label' => 'Mon Jeu Maison']);
        $gameRequest = GameRequest::factory()->create(['name' => 'Mon Jeu Maison']);

        $this->actingAs($admin)
            ->patch(route('admin.game-requests.reject', $gameRequest))
            ->assertRedirect(route('admin.game-requests.index'));

        $this->assertSame(GameRequest::STATUS_REJECTED, $gameRequest->fresh()->status);
        $this->assertNull($event->fresh()->game_id);
        $this->assertSame('Mon Jeu Maison', $event->fresh()->game_label);
    }

    /**
     * Vérifie que AdminSeeder crée bien le compte administrateur dédié.
     */
    public function test_admin_seeder_cree_le_compte_dedie(): void
    {
        config(['app.admin.email' => 'admin-test@example.com', 'app.admin.password' => 'secret1234']);

        $this->seed(AdminSeeder::class);

        $admin = User::where('email', 'admin-test@example.com')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->is_admin);
    }
}
