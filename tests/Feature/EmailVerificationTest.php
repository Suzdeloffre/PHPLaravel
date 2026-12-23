<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function lienSigne(User $user, ?string $hash = null): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => $hash ?? sha1($user->getEmailForVerification()),
        ]);
    }

    public function test_la_page_de_verification_s_affiche_si_l_email_n_est_pas_verifie(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get(route('verification.notice'))
            ->assertOk();
    }

    public function test_la_page_de_verification_redirige_si_l_email_est_deja_verifie(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('verification.notice'))
            ->assertRedirect(route('events.index'));
    }

    public function test_le_lien_signe_verifie_l_adresse(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get($this->lienSigne($user));

        $response->assertRedirect(route('events.index'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_un_hash_falsifie_est_refuse(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get($this->lienSigne($user, sha1('autre@example.com')))
            ->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_un_lien_non_signe_est_refuse(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('verification.verify', ['id' => $user->id, 'hash' => sha1($user->email)]))
            ->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_le_lien_d_un_autre_utilisateur_est_refuse(): void
    {
        $user = User::factory()->unverified()->create();
        $autre = User::factory()->unverified()->create();

        $this->actingAs($user)->get($this->lienSigne($autre))->assertForbidden();

        $this->assertFalse($autre->fresh()->hasVerifiedEmail());
    }

    public function test_renvoi_du_lien_de_verification(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.send'));

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas('status');
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_pas_de_renvoi_si_l_adresse_est_deja_verifiee(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('verification.send'))
            ->assertRedirect(route('events.index'));

        Notification::assertNothingSent();
    }
}
