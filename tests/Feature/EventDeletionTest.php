<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Vérifie les règles de suppression et d'annulation d'un évènement (§6.7, §13.4).
 */
class EventDeletionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Vérifie que la suppression est refusée si au moins un inscrit est accepté.
     */
    public function test_suppression_refusee_avec_un_inscrit_accepte(): void
    {
        $host = User::factory()->create();
        $event = Event::factory()->for($host, 'host')->create();
        Registration::factory()->accepted()->for($event)->create();

        $this->actingAs($host)
            ->delete(route('events.destroy', $event))
            ->assertForbidden();

        $this->assertModelExists($event);
    }

    /**
     * Vérifie que la suppression est refusée avec un inscrit ayant demandé sa désinscription (statut actif).
     */
    public function test_suppression_refusee_avec_une_demande_de_desinscription(): void
    {
        $host = User::factory()->create();
        $event = Event::factory()->for($host, 'host')->create();
        Registration::factory()->withdrawalRequested()->for($event)->create();

        $this->actingAs($host)
            ->delete(route('events.destroy', $event))
            ->assertForbidden();

        $this->assertModelExists($event);
    }

    /**
     * Vérifie que la suppression est autorisée avec uniquement des lignes pending, refused ou withdrawn.
     */
    public function test_suppression_autorisee_avec_seulement_pending_refused_ou_withdrawn(): void
    {
        $host = User::factory()->create();
        $event = Event::factory()->manual()->for($host, 'host')->create();
        Registration::factory()->pending()->for($event)->create();
        Registration::factory()->refused()->for($event)->create();
        Registration::factory()->withdrawn()->for($event)->create();

        $this->actingAs($host)
            ->delete(route('events.destroy', $event))
            ->assertRedirect(route('events.index'));

        $this->assertModelMissing($event);
        $this->assertSame(0, Registration::where('event_id', $event->id)->count());
    }

    /**
     * Vérifie que l'annulation passe le statut à cancelled même avec des inscrits et laisse la page consultable.
     */
    public function test_annulation_passe_le_statut_a_cancelled_et_reste_consultable(): void
    {
        $host = User::factory()->create();
        $event = Event::factory()->for($host, 'host')->create();
        Registration::factory()->accepted()->for($event)->create();

        $this->actingAs($host)
            ->patch(route('events.cancel', $event))
            ->assertRedirect(route('events.show', $event));

        $this->assertSame(Event::STATUS_CANCELLED, $event->fresh()->status);

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Cet évènement a été annulé.');
    }
}
