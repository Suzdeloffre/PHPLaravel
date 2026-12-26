<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventSession;
use App\Models\Game;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Vérifie le CRUD complet des évènements, les salons, la sécurité des champs et les séances de campagne (§6.5, §7.2).
 */
class EventCrudAndSessionsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Vérifie qu'un salon n'enregistre ni min_players, ni max_players, ni acceptance_mode même s'ils sont envoyés.
     */
    public function test_un_salon_ignore_les_champs_d_inscription(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('events.store'), [
            'title' => 'Festival du Jeu',
            'description' => 'Plus d\'infos : https://example.org/festival',
            'type' => Event::TYPE_CONVENTION,
            'city' => 'Dijon',
            'acceptance_mode' => Event::MODE_AUTO,
            'min_players' => 2,
            'max_players' => 10,
            'starts_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
        ])->assertRedirect();

        $event = Event::firstOrFail();
        $this->assertSame(Event::TYPE_CONVENTION, $event->type);
        $this->assertNull($event->acceptance_mode);
        $this->assertNull($event->min_players);
        $this->assertNull($event->max_players);
    }

    /**
     * Vérifie que user_id, status et type ne peuvent pas être falsifiés via la requête.
     */
    public function test_type_non_modifiable_et_champs_sensibles_proteges(): void
    {
        $host = User::factory()->create();
        $other = User::factory()->create();
        $event = Event::factory()->oneShot()->for($host, 'host')->create();

        $this->actingAs($host)->patch(route('events.update', $event), [
            'user_id' => $other->id,
            'status' => Event::STATUS_CANCELLED,
            'type' => Event::TYPE_CAMPAIGN,
            'title' => 'Titre mis à jour',
            'description' => 'Description mise à jour.',
            'city' => 'Besançon',
            'acceptance_mode' => Event::MODE_MANUAL,
            'min_players' => 2,
            'max_players' => 6,
        ])->assertRedirect(route('events.show', $event));

        $event->refresh();
        $this->assertSame($host->id, $event->user_id);
        $this->assertSame(Event::STATUS_OPEN, $event->status);
        $this->assertSame(Event::TYPE_ONE_SHOT, $event->type);
        $this->assertSame('Titre mis à jour', $event->title);
    }

    /**
     * Vérifie que max_players ne peut pas descendre sous le nombre d'inscrits actifs avec message métier en français.
     */
    public function test_max_players_ne_peut_pas_descendre_sous_le_nombre_d_inscrits(): void
    {
        $host = User::factory()->create();
        $event = Event::factory()->for($host, 'host')->create(['min_players' => 2, 'max_players' => 6]);
        Registration::factory()->count(4)->accepted()->for($event)->create();

        $response = $this->actingAs($host)->patch(route('events.update', $event), [
            'title' => $event->title,
            'description' => $event->description,
            'city' => $event->city,
            'acceptance_mode' => Event::MODE_AUTO,
            'min_players' => 2,
            'max_players' => 3,
        ]);

        $response->assertSessionHasErrors('max_players');
        $this->assertStringContainsString('4 inscrits', session('errors')->first('max_players'));
        $this->assertSame(6, $event->fresh()->max_players);
    }

    /**
     * Vérifie que l'adresse et les participants sont masqués aux visiteurs et visibles pour l'hôte et les acceptés.
     */
    public function test_details_prives_masques_sur_show_pour_les_non_autorises(): void
    {
        $host = User::factory()->create();
        $accepted = User::factory()->create(['name' => 'Alice Acceptée']);
        $stranger = User::factory()->create();
        $event = Event::factory()->for($host, 'host')->create([
            'address' => '42 rue Secrète',
            'game_id' => Game::factory()->create(['name' => 'Catan'])->id,
        ]);
        Registration::factory()->accepted()->for($event)->for($accepted)->create();

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertDontSee('42 rue Secrète')
            ->assertDontSee('Alice Acceptée');

        $this->actingAs($stranger)->get(route('events.show', $event))
            ->assertOk()
            ->assertDontSee('42 rue Secrète')
            ->assertDontSee('Alice Acceptée');

        $this->actingAs($accepted)->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('42 rue Secrète')
            ->assertSee('Alice Acceptée');

        $this->actingAs($host)->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('42 rue Secrète')
            ->assertSee('Alice Acceptée');
    }

    /**
     * Vérifie l'ajout, la modification et la suppression de séances d'une campagne, et les garde-fous associés.
     */
    public function test_gestion_des_seances_d_une_campagne(): void
    {
        $host = User::factory()->create();
        $campaign = Event::factory()->campaign()->for($host, 'host')
            ->has(EventSession::factory()->upcoming(), 'sessions')
            ->create();

        $initialSession = $campaign->sessions()->first();

        // Impossible de supprimer la dernière séance restante.
        $this->actingAs($host)
            ->delete(route('sessions.destroy', $initialSession))
            ->assertSessionHasErrors('session');
        $this->assertSame(1, $campaign->sessions()->count());

        // Ajout d'une deuxième séance.
        $newStart = now()->addDays(20)->setTime(19, 0);
        $this->actingAs($host)->post(route('sessions.store', $campaign), [
            'starts_at' => $newStart->format('Y-m-d\TH:i'),
            'ends_at' => $newStart->copy()->addHours(3)->format('Y-m-d\TH:i'),
        ])->assertRedirect();
        $this->assertSame(2, $campaign->sessions()->count());

        // Modification d'une séance future.
        $addedSession = $campaign->sessions()->latest('id')->first();
        $movedStart = now()->addDays(25)->setTime(20, 0);
        $this->actingAs($host)->patch(route('sessions.update', $addedSession), [
            'starts_at' => $movedStart->format('Y-m-d\TH:i'),
            'ends_at' => $movedStart->copy()->addHours(2)->format('Y-m-d\TH:i'),
        ])->assertRedirect();
        $this->assertTrue($movedStart->equalTo($addedSession->fresh()->starts_at));

        // Suppression autorisée maintenant qu'il y a 2 séances.
        $this->actingAs($host)->delete(route('sessions.destroy', $addedSession))->assertRedirect();
        $this->assertSame(1, $campaign->sessions()->count());

        // Impossible de modifier une séance passée.
        $pastSession = EventSession::factory()->past()->for($campaign)->create();
        $this->actingAs($host)->patch(route('sessions.update', $pastSession), [
            'starts_at' => now()->addDays(30)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('session');
    }

    /**
     * Vérifie qu'on ne peut pas ajouter de séance supplémentaire à une partie ponctuelle.
     */
    public function test_ajout_de_seance_refuse_pour_une_partie_ponctuelle(): void
    {
        $host = User::factory()->create();
        $oneShot = Event::factory()->oneShot()->for($host, 'host')->create();

        $this->actingAs($host)->post(route('sessions.store', $oneShot), [
            'starts_at' => now()->addDays(15)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('session');

        $this->assertSame(1, $oneShot->sessions()->count());
    }
}
