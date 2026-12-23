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

    public function test_un_compte_connecte_n_est_pas_redirige_pour_creer_un_evenement(): void
    {
        // events.create est encore un bouchon (501) : seule l'absence de redirection compte.
        $response = $this->actingAs(User::factory()->create())->get(route('events.create'));
        $this->assertFalse($response->isRedirect());
    }

    public function test_un_visiteur_est_redirige_vers_la_connexion_pour_l_administration(): void
    {
        $this->get(route('admin.game-requests.index'))->assertRedirect(route('login'));
    }
}
