<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_mot_de_passe_oublie_s_affiche(): void
    {
        $this->get(route('password.request'))->assertOk();
    }

    public function test_le_lien_de_reinitialisation_est_envoye(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $response = $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHas('status', __('passwords.sent'));
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_meme_reponse_pour_un_email_inconnu(): void
    {
        Notification::fake();

        $response = $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'inconnu@example.com']);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHas('status', __('passwords.sent'));
        $response->assertSessionHasNoErrors();
        Notification::assertNothingSent();
    }

    public function test_la_page_de_reinitialisation_s_affiche(): void
    {
        $this->get(route('password.reset', ['token' => 'abc', 'email' => 'a@example.com']))
            ->assertOk()
            ->assertSee('a@example.com');
    }

    public function test_reinitialisation_avec_un_jeton_valide(): void
    {
        $user = User::factory()->create(['password' => 'ancien-mdp']);
        $ancienRememberToken = $user->remember_token;
        $token = Password::createToken($user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'nouveau-mdp',
            'password_confirmation' => 'nouveau-mdp',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');
        $user->refresh();
        $this->assertTrue(Hash::check('nouveau-mdp', $user->password));
        $this->assertNotSame($ancienRememberToken, $user->remember_token);
    }

    public function test_reinitialisation_avec_un_jeton_invalide_est_refusee(): void
    {
        $user = User::factory()->create(['password' => 'ancien-mdp']);

        $response = $this->post(route('password.update'), [
            'token' => 'faux-jeton',
            'email' => $user->email,
            'password' => 'nouveau-mdp',
            'password_confirmation' => 'nouveau-mdp',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('ancien-mdp', $user->fresh()->password));
    }
}
