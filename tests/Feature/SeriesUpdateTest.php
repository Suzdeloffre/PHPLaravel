<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventSession;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Vérifie la génération, l'aperçu, la modification, le décalage, l'annulation et la suppression d'une série (§6.6, §13.4).
 */
class SeriesUpdateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée une série composée d'une date passée, deux dates à venir et une date annulée.
     *
     * Entrée : $host (utilisateur hôte).
     * Sortie : tableau associatif des 4 évènements créés.
     */
    private function createSampleSeries(User $host): array
    {
        $seriesId = (string) Str::uuid();

        $makeEvent = function ($start, bool $cancelled = false) use ($host, $seriesId): Event {
            $factory = Event::factory()->regular()->for($host, 'host')
                ->has(EventSession::factory()->state([
                    'starts_at' => $start,
                    'ends_at' => $start->copy()->addHours(3),
                ]), 'sessions');

            if ($cancelled) {
                $factory = $factory->cancelled();
            }

            return $factory->create([
                'series_id' => $seriesId,
                'title' => 'Jeux du lundi',
                'city' => 'Besançon',
                'min_players' => 2,
                'max_players' => 8,
            ]);
        };

        return [
            'past' => $makeEvent(now()->subWeeks(1)->setTime(18, 30)),
            'first' => $makeEvent(now()->addDays(5)->setTime(18, 30)),
            'second' => $makeEvent(now()->addDays(12)->setTime(18, 30)),
            'cancelled' => $makeEvent(now()->addDays(19)->setTime(18, 30), cancelled: true),
        ];
    }

    /**
     * Vérifie que l'aperçu renvoie les dates calculées en session flash sans rien créer en base.
     */
    public function test_apercu_de_serie_renvoie_les_dates_sans_ecrire_en_base(): void
    {
        $user = User::factory()->create();
        $start = now()->addDays(3)->setTime(18, 30);

        $response = $this->actingAs($user)->post(route('events.preview'), [
            'starts_at' => $start->format('Y-m-d\TH:i'),
            'until' => $start->copy()->addWeeks(3)->format('Y-m-d'),
            'frequency' => Event::FREQ_WEEKLY,
        ]);

        $response->assertRedirect(route('events.create'))
            ->assertSessionHas('preview');

        $this->assertCount(4, session('preview'));
        $this->assertSame(0, Event::count());

        $this->actingAs($user)
            ->withSession(['preview' => session('preview')])
            ->get(route('events.create'))
            ->assertOk()
            ->assertSee('Aperçu de la série (4 dates)')
            ->assertSee($start->translatedFormat('l j F Y à H\hi'));
    }

    /**
     * Vérifie que la création avec generate_series crée N évènements partageant le même series_id.
     */
    public function test_creation_d_une_serie_cree_plusieurs_evenements_avec_meme_series_id(): void
    {
        $user = User::factory()->create();
        $start = now()->addDays(3)->setTime(18, 30);

        $response = $this->actingAs($user)->post(route('events.store'), [
            'title' => 'Jeux du lundi au CROUS',
            'description' => 'Soirée hebdomadaire.',
            'type' => Event::TYPE_REGULAR,
            'city' => 'Besançon',
            'address' => 'CROUS Bouloie',
            'acceptance_mode' => Event::MODE_AUTO,
            'min_players' => 2,
            'max_players' => 12,
            'starts_at' => $start->format('Y-m-d\TH:i'),
            'ends_at' => $start->copy()->addHours(3)->format('Y-m-d\TH:i'),
            'generate_series' => 1,
            'frequency' => Event::FREQ_WEEKLY,
            'until' => $start->copy()->addWeeks(2)->format('Y-m-d'),
        ]);

        $response->assertRedirect();
        $events = Event::with('sessions')->get();
        $this->assertCount(3, $events);
        $this->assertCount(1, $events->pluck('series_id')->unique());
        $this->assertNotNull($events->first()->series_id);
        $this->assertSame(180, (int) $events->last()->sessions->first()->starts_at->diffInMinutes($events->last()->sessions->first()->ends_at));
    }

    /**
     * Vérifie que scope=one ne modifie qu'une seule date de la série.
     */
    public function test_scope_one_ne_touche_qu_une_date(): void
    {
        $host = User::factory()->create();
        $series = $this->createSampleSeries($host);

        $this->actingAs($host)->patch(route('events.update', $series['first']), [
            'scope' => Event::SCOPE_ONE,
            'title' => 'Spéciale cette semaine',
            'description' => 'Description modifiée.',
            'city' => 'Besançon',
            'acceptance_mode' => Event::MODE_AUTO,
            'min_players' => 2,
            'max_players' => 8,
        ])->assertRedirect(route('events.show', $series['first']));

        $this->assertSame('Spéciale cette semaine', $series['first']->fresh()->title);
        $this->assertSame('Jeux du lundi', $series['second']->fresh()->title);
    }

    /**
     * Vérifie que scope=series modifie toutes les dates à venir non annulées et ignore les dates passées et annulées.
     */
    public function test_scope_series_ignore_les_dates_passees_et_annulees(): void
    {
        $host = User::factory()->create();
        $series = $this->createSampleSeries($host);

        $this->actingAs($host)->patch(route('events.update', $series['first']), [
            'scope' => Event::SCOPE_SERIES,
            'title' => 'Nouveau titre série',
            'description' => 'Nouvelle description.',
            'city' => 'Belfort',
            'acceptance_mode' => Event::MODE_AUTO,
            'min_players' => 2,
            'max_players' => 10,
        ])->assertRedirect(route('events.show', $series['first']));

        $this->assertSame('Nouveau titre série', $series['first']->fresh()->title);
        $this->assertSame('Nouveau titre série', $series['second']->fresh()->title);
        $this->assertSame('Jeux du lundi', $series['past']->fresh()->title);
        $this->assertSame('Jeux du lundi', $series['cancelled']->fresh()->title);
    }

    /**
     * Vérifie que le décalage de N jours s'applique à toutes les dates à venir non annulées.
     */
    public function test_decalage_de_n_jours_applique_a_toutes_les_dates_a_venir(): void
    {
        $host = User::factory()->create();
        $series = $this->createSampleSeries($host);

        $firstBefore = $series['first']->startsAt()->copy();
        $secondBefore = $series['second']->startsAt()->copy();
        $pastBefore = $series['past']->startsAt()->copy();

        $this->actingAs($host)->patch(route('events.update', $series['first']), [
            'scope' => Event::SCOPE_SERIES,
            'title' => 'Jeux du mardi',
            'description' => 'Décalé au mardi.',
            'city' => 'Besançon',
            'acceptance_mode' => Event::MODE_AUTO,
            'min_players' => 2,
            'max_players' => 8,
            'shift_days' => 1,
        ])->assertRedirect(route('events.show', $series['first']));

        $this->assertTrue($firstBefore->copy()->addDay()->equalTo($series['first']->fresh('sessions')->startsAt()));
        $this->assertTrue($secondBefore->copy()->addDay()->equalTo($series['second']->fresh('sessions')->startsAt()));
        $this->assertTrue($pastBefore->equalTo($series['past']->fresh('sessions')->startsAt()));
    }

    /**
     * Vérifie qu'un décalage faisant tomber une séance dans le passé est refusé et ne modifie aucune date.
     */
    public function test_decalage_refuse_s_il_tombe_dans_le_passe(): void
    {
        $host = User::factory()->create();
        $series = $this->createSampleSeries($host);
        $secondBefore = $series['second']->startsAt()->copy();

        $this->actingAs($host)->patch(route('events.update', $series['first']), [
            'scope' => Event::SCOPE_SERIES,
            'title' => 'Titre refusé',
            'description' => 'Description.',
            'city' => 'Besançon',
            'acceptance_mode' => Event::MODE_AUTO,
            'min_players' => 2,
            'max_players' => 8,
            'shift_days' => -10,
        ])->assertSessionHasErrors('shift_days');

        $this->assertSame('Jeux du lundi', $series['first']->fresh()->title);
        $this->assertSame('Jeux du lundi', $series['second']->fresh()->title);
        $this->assertTrue($secondBefore->equalTo($series['second']->fresh('sessions')->startsAt()));
    }

    /**
     * Vérifie qu'un décalage entrant en collision avec une date annulée de la série est refusé.
     */
    public function test_decalage_refuse_si_collision_avec_une_date_annulee(): void
    {
        $host = User::factory()->create();
        $series = $this->createSampleSeries($host);

        // second est à J+12, cancelled est à J+19 : un décalage de +7 ferait tomber second sur le jour de cancelled.
        $this->actingAs($host)->patch(route('events.update', $series['first']), [
            'scope' => Event::SCOPE_SERIES,
            'title' => 'Collision',
            'description' => 'Description.',
            'city' => 'Besançon',
            'acceptance_mode' => Event::MODE_AUTO,
            'min_players' => 2,
            'max_players' => 8,
            'shift_days' => 7,
        ])->assertSessionHasErrors('shift_days');

        $this->assertSame('Jeux du lundi', $series['first']->fresh()->title);
    }

    /**
     * Vérifie qu'un maximum trop bas sur une date de la série annule toute la modification.
     */
    public function test_maximum_trop_bas_annule_toute_la_modification_de_serie(): void
    {
        $host = User::factory()->create();
        $series = $this->createSampleSeries($host);
        Registration::factory()->count(5)->accepted()->for($series['second'])->create();

        $this->actingAs($host)->patch(route('events.update', $series['first']), [
            'scope' => Event::SCOPE_SERIES,
            'title' => 'Ne doit pas changer',
            'description' => 'Description.',
            'city' => 'Besançon',
            'acceptance_mode' => Event::MODE_AUTO,
            'min_players' => 2,
            'max_players' => 4,
        ])->assertSessionHasErrors('max_players');

        $this->assertSame('Jeux du lundi', $series['first']->fresh()->title);
        $this->assertSame(8, $series['first']->fresh()->max_players);
        $this->assertSame(8, $series['second']->fresh()->max_players);
    }

    /**
     * Vérifie que l'annulation de la série annule toutes les dates à venir mais laisse les dates passées intactes.
     */
    public function test_annulation_de_la_serie_annule_les_dates_a_venir(): void
    {
        $host = User::factory()->create();
        $series = $this->createSampleSeries($host);

        $this->actingAs($host)->patch(route('events.cancel', $series['first']), [
            'scope' => Event::SCOPE_SERIES,
        ])->assertRedirect(route('events.show', $series['first']));

        $this->assertSame(Event::STATUS_CANCELLED, $series['first']->fresh()->status);
        $this->assertSame(Event::STATUS_CANCELLED, $series['second']->fresh()->status);
        $this->assertSame(Event::STATUS_OPEN, $series['past']->fresh()->status);
    }

    /**
     * Vérifie que la suppression d'une série est refusée avec la liste des dates ayant des inscrits actifs.
     */
    public function test_suppression_de_serie_refusee_avec_liste_des_dates_bloquees(): void
    {
        $host = User::factory()->create();
        $series = $this->createSampleSeries($host);
        Registration::factory()->accepted()->for($series['second'])->create();

        $expectedDateLabel = $series['second']->startsAt()->translatedFormat('l j F');

        $response = $this->actingAs($host)->delete(route('events.destroy', $series['first']), [
            'scope' => Event::SCOPE_SERIES,
        ]);

        $response->assertSessionHasErrors('series');
        $this->assertStringContainsString($expectedDateLabel, session('errors')->first('series'));
        $this->assertModelExists($series['first']);
        $this->assertModelExists($series['second']);
    }

    /**
     * Vérifie que la suppression d'une série sans inscrit actif supprime les dates à venir et garde l'historique.
     */
    public function test_suppression_de_serie_sans_inscrit_supprime_uniquement_les_dates_a_venir(): void
    {
        $host = User::factory()->create();
        $series = $this->createSampleSeries($host);

        $this->actingAs($host)->delete(route('events.destroy', $series['first']), [
            'scope' => Event::SCOPE_SERIES,
        ])->assertRedirect(route('events.index'));

        $this->assertModelMissing($series['first']);
        $this->assertModelMissing($series['second']);
        $this->assertModelExists($series['past']);
        $this->assertModelExists($series['cancelled']);
    }
}
