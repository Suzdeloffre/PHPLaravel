<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Vérifie les droits d'accès (middleware auth et Gates) sur les actions d'évènements (§4, §13.4).
 */
class EventAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Vérifie qu'un visiteur non connecté est redirigé vers la page de connexion pour toutes les actions protégées.
     */
    public function test_un_visiteur_est_redirige_vers_la_connexion(): void
    {
        $event = Event::factory()->create();

        $this->get(route('events.create'))->assertRedirect(route('login'));
        $this->post(route('events.preview'))->assertRedirect(route('login'));
        $this->post(route('events.store'))->assertRedirect(route('login'));
        $this->get(route('events.edit', $event))->assertRedirect(route('login'));
        $this->patch(route('events.update', $event))->assertRedirect(route('login'));
        $this->patch(route('events.cancel', $event))->assertRedirect(route('login'));
        $this->delete(route('events.destroy', $event))->assertRedirect(route('login'));
        $this->patch(route('events.toggle-registrations', $event))->assertRedirect(route('login'));
    }

    /**
     * Vérifie qu'un utilisateur qui n'est pas l'hôte reçoit 403 sur edit, update, cancel, destroy et toggle.
     */
    public function test_un_autre_utilisateur_recoit_403_sur_les_actions_de_gestion(): void
    {
        $host = User::factory()->create();
        $other = User::factory()->create();
        $event = Event::factory()->campaign()->for($host, 'host')->create();
        $session = $event->sessions->first();

        $this->actingAs($other)->get(route('events.edit', $event))->assertForbidden();
        $this->actingAs($other)->patch(route('events.update', $event), [
            'title' => 'Piratage',
            'description' => 'Tentative',
            'city' => 'Besançon',
            'acceptance_mode' => Event::MODE_AUTO,
            'min_players' => 2,
            'max_players' => 5,
        ])->assertForbidden();
        $this->actingAs($other)->patch(route('events.cancel', $event))->assertForbidden();
        $this->actingAs($other)->delete(route('events.destroy', $event))->assertForbidden();
        $this->actingAs($other)->patch(route('events.toggle-registrations', $event))->assertForbidden();

        $this->actingAs($other)->post(route('sessions.store', $event), [
            'starts_at' => now()->addWeeks(5)->format('Y-m-d\TH:i'),
        ])->assertForbidden();
        $this->actingAs($other)->patch(route('sessions.update', $session), [
            'starts_at' => now()->addWeeks(6)->format('Y-m-d\TH:i'),
        ])->assertForbidden();
        $this->actingAs($other)->delete(route('sessions.destroy', $session))->assertForbidden();
    }

    /**
     * Vérifie qu'un évènement annulé ne peut plus être modifié, annulé à nouveau ni voir ses inscriptions rouvertes.
     */
    public function test_un_evenement_annule_ne_peut_plus_etre_gere(): void
    {
        $host = User::factory()->create();
        $cancelled = Event::factory()->cancelled()->for($host, 'host')->create();

        $this->actingAs($host)->get(route('events.edit', $cancelled))->assertForbidden();
        $this->actingAs($host)->patch(route('events.update', $cancelled), [
            'title' => 'Réouverture',
            'description' => 'Tentative',
            'city' => 'Besançon',
            'acceptance_mode' => Event::MODE_AUTO,
            'min_players' => 2,
            'max_players' => 5,
        ])->assertForbidden();
        $this->actingAs($host)->patch(route('events.cancel', $cancelled))->assertForbidden();
        $this->actingAs($host)->patch(route('events.toggle-registrations', $cancelled))->assertForbidden();
    }

    /**
     * Vérifie que l'hôte peut fermer puis rouvrir manuellement les inscriptions.
     */
    public function test_l_hote_peut_fermer_et_rouvrir_les_inscriptions(): void
    {
        $host = User::factory()->create();
        $event = Event::factory()->for($host, 'host')->create(['registrations_closed' => false]);

        $this->actingAs($host)->patch(route('events.toggle-registrations', $event))->assertRedirect();
        $this->assertTrue($event->fresh()->registrations_closed);

        $this->actingAs($host)->patch(route('events.toggle-registrations', $event))->assertRedirect();
        $this->assertFalse($event->fresh()->registrations_closed);
    }
}
