<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class GatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_seul_l_hote_gere_un_evenement_non_annule(): void
    {
        $event = Event::factory()->create();

        $this->assertTrue(Gate::forUser($event->host)->allows('manage-event', $event));
        $this->assertFalse(Gate::forUser(User::factory()->create())->allows('manage-event', $event));

        $event->update(['status' => Event::STATUS_CANCELLED]);
        $this->assertFalse(Gate::forUser($event->host)->allows('manage-event', $event));
    }

    public function test_l_hote_supprime_seulement_sans_inscrit_actif(): void
    {
        $event = Event::factory()->create();
        Registration::factory()->pending()->for($event)->create();

        $this->assertTrue(Gate::forUser($event->host)->allows('delete-event', $event));
        $this->assertFalse(Gate::forUser(User::factory()->create())->allows('delete-event', $event));

        Registration::factory()->accepted()->for($event)->create();
        $this->assertFalse(Gate::forUser($event->host)->allows('delete-event', $event));
    }

    public function test_inscription_permise_a_un_joueur_mais_pas_a_l_hote(): void
    {
        $event = Event::factory()->create();

        $this->assertTrue(Gate::forUser(User::factory()->create())->allows('register-event', $event));
        $this->assertFalse(Gate::forUser($event->host)->allows('register-event', $event));
    }

    public function test_details_visibles_pour_l_hote_et_un_accepte_seulement(): void
    {
        $event = Event::factory()->create();
        $accepted = Registration::factory()->accepted()->for($event)->create()->user;
        $pending = Registration::factory()->pending()->for($event)->create()->user;

        $this->assertTrue(Gate::forUser($event->host)->allows('view-event-details', $event));
        $this->assertTrue(Gate::forUser($accepted)->allows('view-event-details', $event));
        $this->assertFalse(Gate::forUser($pending)->allows('view-event-details', $event));
    }

    public function test_l_hote_gere_les_inscriptions_et_le_joueur_retire_la_sienne(): void
    {
        $registration = Registration::factory()->create();
        $stranger = User::factory()->create();

        $this->assertTrue(Gate::forUser($registration->event->host)->allows('manage-registration', $registration));
        $this->assertFalse(Gate::forUser($registration->user)->allows('manage-registration', $registration));
        $this->assertTrue(Gate::forUser($registration->user)->allows('withdraw-registration', $registration));
        $this->assertFalse(Gate::forUser($stranger)->allows('withdraw-registration', $registration));
    }

    public function test_commentaire_supprimable_par_l_auteur_et_l_hote_pas_un_tiers(): void
    {
        $comment = Comment::factory()->create();

        $this->assertTrue(Gate::forUser($comment->user)->allows('delete-comment', $comment));
        $this->assertTrue(Gate::forUser($comment->event->host)->allows('delete-comment', $comment));
        $this->assertFalse(Gate::forUser(User::factory()->create())->allows('delete-comment', $comment));
    }

    public function test_seul_un_administrateur_passe_la_gate_admin(): void
    {
        $this->assertTrue(Gate::forUser(User::factory()->admin()->create())->allows('admin'));
        $this->assertFalse(Gate::forUser(User::factory()->create())->allows('admin'));
    }

    public function test_un_visiteur_est_refuse_partout(): void
    {
        $event = Event::factory()->create();

        $this->assertFalse(Gate::allows('manage-event', $event));
        $this->assertFalse(Gate::allows('register-event', $event));
        $this->assertFalse(Gate::allows('admin'));
    }
}
