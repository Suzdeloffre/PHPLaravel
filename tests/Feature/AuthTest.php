<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function donneesInscription(array $surcharge = []): array
    {
        return array_merge([
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'password' => 'motdepasse',
            'password_confirmation' => 'motdepasse',
            'city' => 'Besançon',
        ], $surcharge);
    }

    public function test_les_pages_d_inscription_et_de_connexion_s_affichent(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('Inscription');
        $this->get(route('login'))->assertOk()->assertSee('Connexion');
    }

    public function test_inscription_valide_cree_le_compte_et_connecte_sans_envoyer_de_mail(): void
    {
        Notification::fake();

        $response = $this->post(route('register.store'), $this->donneesInscription());

        $response->assertRedirect(route('events.index'));
        $user = User::where('email', 'alice@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        Notification::assertNothingSent();
    }

    public function test_un_compte_tout_juste_inscrit_accede_directement_aux_pages_reservees(): void
    {
        $this->post(route('register.store'), $this->donneesInscription());

        // events.create est encore un bouchon (501) : on vérifie seulement l'absence de redirection.
        $response = $this->get(route('events.create'));
        $this->assertFalse($response->isRedirect());
        $this->assertFalse(Route::has('verification.notice'));
    }

    public function test_le_mot_de_passe_est_hache(): void
    {
        Notification::fake();

        $this->post(route('register.store'), $this->donneesInscription());

        $user = User::where('email', 'alice@example.com')->firstOrFail();
        $this->assertNotSame('motdepasse', $user->password);
        $this->assertTrue(Hash::check('motdepasse', $user->password));
    }

    public function test_inscription_invalide_est_refusee(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), $this->donneesInscription([
            'name' => '',
            'email' => 'pas-un-email',
            'password' => 'court',
            'password_confirmation' => 'different',
        ]));

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['name', 'email', 'password']);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_inscription_avec_un_email_deja_pris_est_refusee(): void
    {
        User::factory()->create(['email' => 'alice@example.com']);

        $response = $this->post(route('register.store'), $this->donneesInscription());

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_connexion_avec_les_bons_identifiants(): void
    {
        $user = User::factory()->create(['password' => 'motdepasse']);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'motdepasse',
        ]);

        $response->assertRedirect(route('events.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_connexion_ramene_a_la_page_demandee(): void
    {
        $user = User::factory()->create(['password' => 'motdepasse']);

        $this->get(route('profile.edit'))->assertRedirect(route('login'));

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'motdepasse'])
            ->assertRedirect(route('profile.edit'));
    }

    public function test_se_souvenir_de_moi_pose_le_cookie(): void
    {
        $user = User::factory()->create(['password' => 'motdepasse']);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'motdepasse',
            'remember' => '1',
        ]);

        $response->assertCookie(auth()->guard()->getRecallerName());
    }

    public function test_connexion_avec_un_mauvais_mot_de_passe_est_refusee(): void
    {
        $user = User::factory()->create(['password' => 'motdepasse']);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'mauvais',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $response->assertSessionHasInput('email', $user->email);
        $response->assertSessionMissing('_old_input.password');
        $this->assertGuest();
    }

    public function test_un_compte_anonymise_ne_peut_plus_se_connecter(): void
    {
        $user = User::factory()->create(['password' => 'motdepasse']);
        $ancienEmail = $user->email;
        $user->forceFill([
            'name' => 'Utilisateur supprimé',
            'email' => 'deleted-'.$user->id.'@example.invalid',
            'password' => Str::random(64),
            'anonymized_at' => now(),
        ])->save();

        $this->post(route('login.store'), ['email' => $ancienEmail, 'password' => 'motdepasse'])
            ->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'motdepasse'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deconnexion(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_un_utilisateur_connecte_ne_voit_plus_la_page_de_connexion(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('login'))
            ->assertRedirect();
    }
}
