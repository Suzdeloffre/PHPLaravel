<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_accueil_est_accessible_a_un_visiteur(): void
    {
        $this->get(route('home'))->assertOk();
    }

    public function test_un_visiteur_est_redirige_vers_la_connexion_pour_creer_un_evenement(): void
    {
        $this->get(route('events.create'))->assertRedirect(route('login'));
    }

    public function test_un_compte_non_verifie_est_redirige_vers_la_verification(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get(route('events.create'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_un_visiteur_est_redirige_vers_la_connexion_pour_l_administration(): void
    {
        $this->get(route('admin.game-requests.index'))->assertRedirect(route('login'));
    }
}
