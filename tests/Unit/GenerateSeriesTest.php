<?php

namespace Tests\Unit;

use App\Models\Event;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class GenerateSeriesTest extends TestCase
{
    private function days(array $dates): array
    {
        return array_map(fn (Carbon $d) => $d->format('Y-m-d'), $dates);
    }

    public function test_hebdomadaire_une_date_par_semaine_jusqu_a_la_limite_incluse(): void
    {
        $dates = Event::generateSeries(Carbon::parse('2027-01-04 18:30'), Carbon::parse('2027-01-25'), Event::FREQ_WEEKLY);

        $this->assertSame(['2027-01-04', '2027-01-11', '2027-01-18', '2027-01-25'], $this->days($dates));
    }

    public function test_toutes_les_deux_semaines(): void
    {
        $dates = Event::generateSeries(Carbon::parse('2027-01-04 18:30'), Carbon::parse('2027-02-15'), Event::FREQ_BIWEEKLY);

        $this->assertSame(['2027-01-04', '2027-01-18', '2027-02-01', '2027-02-15'], $this->days($dates));
    }

    public function test_deuxieme_mardi_du_mois(): void
    {
        // 12 janvier 2027 est le 2e mardi.
        $dates = Event::generateSeries(Carbon::parse('2027-01-12 20:00'), Carbon::parse('2027-04-30'), Event::FREQ_MONTHLY_NTH);

        $this->assertSame(['2027-01-12', '2027-02-09', '2027-03-09', '2027-04-13'], $this->days($dates));
    }

    public function test_dernier_vendredi_du_mois(): void
    {
        $dates = Event::generateSeries(Carbon::parse('2027-01-29 20:00'), Carbon::parse('2027-04-30'), Event::FREQ_MONTHLY_LAST);

        $this->assertSame(['2027-01-29', '2027-02-26', '2027-03-26', '2027-04-30'], $this->days($dates));
    }

    public function test_un_mois_sans_cinquieme_mardi_est_saute(): void
    {
        // 5e mardi : 30 mars 2027, puis 29 juin 2027 (avril et mai n'en ont pas).
        $dates = Event::generateSeries(Carbon::parse('2027-03-30 20:00'), Carbon::parse('2027-06-30'), Event::FREQ_MONTHLY_NTH);

        $this->assertSame(['2027-03-30', '2027-06-29'], $this->days($dates));
    }

    public function test_la_serie_est_plafonnee_a_52_dates(): void
    {
        $dates = Event::generateSeries(Carbon::parse('2027-01-04 18:30'), Carbon::parse('2030-12-31'), Event::FREQ_WEEKLY);

        $this->assertCount(Event::MAX_OCCURRENCES, $dates);
    }

    public function test_l_heure_de_la_premiere_date_est_conservee(): void
    {
        $dates = Event::generateSeries(Carbon::parse('2027-01-12 20:15'), Carbon::parse('2027-03-31'), Event::FREQ_MONTHLY_NTH);

        foreach ($dates as $date) {
            $this->assertSame('20:15', $date->format('H:i'));
        }
    }
}
