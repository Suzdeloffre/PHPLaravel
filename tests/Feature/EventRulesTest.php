<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventSession;
use App\Models\Game;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class EventRulesTest extends TestCase
{
    use RefreshDatabase;

    private function fill(Event $event, int $count, string $state = 'accepted'): void
    {
        Registration::factory($count)->{$state}()->for($event)->create();
    }

    public function test_un_evenement_termine_est_passe(): void
    {
        $past = Event::factory()->has(EventSession::factory()->past(), 'sessions')->create();
        $upcoming = Event::factory()->create();

        $this->assertTrue($past->isPast());
        $this->assertFalse($upcoming->isPast());
    }

    public function test_les_seances_sont_creees_selon_le_type(): void
    {
        $this->assertCount(1, Event::factory()->oneShot()->create()->sessions);
        $this->assertCount(4, Event::factory()->campaign()->create()->sessions);
        $this->assertCount(2, Event::factory()->has(EventSession::factory(2), 'sessions')->campaign()->create()->sessions);
    }

    public function test_complet_quand_les_acceptes_et_demandes_de_retrait_atteignent_le_maximum(): void
    {
        $event = Event::factory()->create(['max_players' => 3]);
        $this->fill($event, 2);
        $this->fill($event, 1, 'pending');
        $this->assertFalse($event->isFull());

        $this->fill($event, 1, 'withdrawalRequested');
        $this->assertTrue($event->isFull());
    }

    public function test_sans_maximum_un_evenement_n_est_jamais_complet(): void
    {
        $event = Event::factory()->create(['max_players' => null]);
        $this->fill($event, 5);

        $this->assertFalse($event->isFull());
    }

    public function test_sous_le_minimum_seulement_si_a_venir_et_non_annule(): void
    {
        $event = Event::factory()->create(['min_players' => 3]);
        $this->fill($event, 2);
        $this->assertTrue($event->isBelowMinimum());

        $this->fill($event, 1);
        $this->assertFalse($event->isBelowMinimum());

        $cancelled = Event::factory()->cancelled()->create(['min_players' => 3]);
        $this->assertFalse($cancelled->isBelowMinimum());

        $past = Event::factory()->has(EventSession::factory()->past(), 'sessions')->create(['min_players' => 3]);
        $this->assertFalse($past->isBelowMinimum());
    }

    public function test_inscriptions_ouvertes_par_defaut(): void
    {
        $this->assertTrue(Event::factory()->create()->registrationsOpen());
    }

    public function test_inscriptions_fermees_si_closes_annule_salon_complet_ou_commence(): void
    {
        $this->assertFalse(Event::factory()->create(['registrations_closed' => true])->registrationsOpen());
        $this->assertFalse(Event::factory()->cancelled()->create()->registrationsOpen());
        $this->assertFalse(Event::factory()->convention()->create()->registrationsOpen());

        $full = Event::factory()->create(['max_players' => 1]);
        $this->fill($full, 1);
        $this->assertFalse($full->registrationsOpen());

        $started = Event::factory()->startingAt(now()->subHour())->create();
        $this->assertFalse($started->registrationsOpen());
    }

    public function test_peut_s_inscrire_un_joueur_sans_ligne_ou_desinscrit(): void
    {
        $event = Event::factory()->create();
        $this->assertTrue($event->canRegister(User::factory()->create()));

        $withdrawn = Registration::factory()->withdrawn()->for($event)->create()->user;
        $this->assertTrue($event->canRegister($withdrawn));
    }

    public function test_ne_peut_pas_s_inscrire_l_hote_un_refuse_ou_une_demande_en_attente(): void
    {
        $event = Event::factory()->manual()->create();

        $this->assertFalse($event->canRegister($event->host));
        $this->assertFalse($event->canRegister(Registration::factory()->refused()->for($event)->create()->user));
        $this->assertFalse($event->canRegister(Registration::factory()->pending()->for($event)->create()->user));
        $this->assertFalse($event->canRegister(Registration::factory()->accepted()->for($event)->create()->user));
    }

    public function test_desinscription_libre_a_j_moins_3_et_sur_demande_a_j_moins_1(): void
    {
        $start = now()->addDays(10)->setTime(20, 0);
        $event = Event::factory()->startingAt($start)->create();

        $this->travelTo($start->copy()->subDays(3));
        $this->assertTrue($event->fresh()->allowsFreeWithdrawal());

        $this->travelTo($start->copy()->subDay());
        $this->assertFalse($event->fresh()->allowsFreeWithdrawal());
    }

    public function test_seuls_les_acceptes_comptent_comme_inscrits_actifs(): void
    {
        $event = Event::factory()->create();
        $this->fill($event, 1, 'pending');
        $this->fill($event, 1, 'refused');
        $this->fill($event, 1, 'withdrawn');
        $this->assertFalse($event->hasActiveRegistrations());

        $this->fill($event, 1, 'accepted');
        $this->assertTrue($event->hasActiveRegistrations());
    }

    public function test_details_visibles_pour_l_hote_et_les_inscrits_comptes(): void
    {
        $event = Event::factory()->create();

        $this->assertFalse($event->isVisibleDetailsFor(null));
        $this->assertTrue($event->isVisibleDetailsFor($event->host));
        $this->assertTrue($event->isVisibleDetailsFor(Registration::factory()->accepted()->for($event)->create()->user));
        $this->assertTrue($event->isVisibleDetailsFor(Registration::factory()->withdrawalRequested()->for($event)->create()->user));
        $this->assertFalse($event->isVisibleDetailsFor(Registration::factory()->pending()->for($event)->create()->user));
        $this->assertFalse($event->isVisibleDetailsFor(Registration::factory()->refused()->for($event)->create()->user));
        $this->assertFalse($event->isVisibleDetailsFor(User::factory()->create()));
    }

    public function test_cibles_d_une_modification_une_date_ou_la_serie_a_venir_non_annulee(): void
    {
        $series = (string) Str::uuid();
        $host = User::factory()->create();
        $make = fn ($factory) => $factory->regular()->for($host, 'host')->create(['series_id' => $series]);

        $past = $make(Event::factory()->has(EventSession::factory()->past(), 'sessions'));
        $current = $make(Event::factory()->startingAt(now()->addWeek()));
        $next = $make(Event::factory()->startingAt(now()->addWeeks(2)));
        $cancelled = $make(Event::factory()->cancelled()->startingAt(now()->addWeeks(3)));
        $other = Event::factory()->regular()->create(['series_id' => (string) Str::uuid()]);

        $this->assertSame([$current->id], $current->targetsFor(Event::SCOPE_ONE)->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$current->id, $next->id], $current->targetsFor(Event::SCOPE_SERIES)->pluck('id')->all());

        $single = Event::factory()->create();
        $this->assertSame([$single->id], $single->targetsFor(Event::SCOPE_SERIES)->pluck('id')->all());
    }

    public function test_nom_du_jeu_du_catalogue_ou_note_librement(): void
    {
        $game = Game::factory()->create(['name' => 'Catan']);

        $this->assertSame('Catan', Event::factory()->for($game)->create()->gameName());
        $this->assertSame('Brindlewood Bay', Event::factory()->create(['game_id' => null, 'game_label' => 'Brindlewood Bay'])->gameName());
    }
}
