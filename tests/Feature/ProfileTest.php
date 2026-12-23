<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_invite_est_redirige_vers_la_connexion(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->patch(route('profile.update'), [])->assertRedirect(route('login'));
    }

    public function test_la_page_profil_s_affiche_avec_les_valeurs_actuelles(): void
    {
        $user = User::factory()->create(['name' => 'Alice', 'city' => 'Dijon']);

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Alice')
            ->assertSee('Dijon');
    }

    public function test_mise_a_jour_du_nom_et_de_la_ville(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'Nouveau nom',
            'email' => $user->email,
            'city' => '  Belfort  ',
        ])->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Nouveau nom', $user->name);
        $this->assertSame('Belfort', $user->city);
        $this->assertNotNull($user->email_verified_at);
        Notification::assertNothingSent();
    }

    public function test_changer_d_email_demande_une_nouvelle_verification(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => 'nouvelle@example.com',
            'city' => $user->city,
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('nouvelle@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_l_email_d_un_autre_compte_est_refuse(): void
    {
        $other = User::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $other->email,
        ])->assertSessionHasErrors('email');
    }

    public function test_changement_de_mot_de_passe_avec_le_mot_de_passe_actuel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'current_password' => 'password',
            'password' => 'nouveau-secret',
            'password_confirmation' => 'nouveau-secret',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('nouveau-secret', $user->refresh()->password));
    }

    public function test_un_mauvais_mot_de_passe_actuel_est_refuse(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'current_password' => 'mauvais',
            'password' => 'nouveau-secret',
            'password_confirmation' => 'nouveau-secret',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_le_mot_de_passe_actuel_est_obligatoire_pour_en_changer(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'nouveau-secret',
            'password_confirmation' => 'nouveau-secret',
        ])->assertSessionHasErrors('current_password');
    }
}
