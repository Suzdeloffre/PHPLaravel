<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Event;
use App\Models\GameRequest;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_invite_est_redirige_vers_la_connexion(): void
    {
        $this->get(route('profile.delete'))->assertRedirect(route('login'));
        $this->delete(route('profile.destroy'))->assertRedirect(route('login'));
    }

    public function test_la_page_de_confirmation_annonce_les_consequences(): void
    {
        $user = User::factory()->create();
        $upcoming = Event::factory()->for($user, 'host')->create();
        Event::factory()->for($user, 'host')->create();                       // à venir, sans inscrit
        Event::factory()->for($user, 'host')->startingAt(now()->subWeek())->create();   // passé
        Event::factory()->for($user, 'host')->cancelled()->create();          // déjà annulé
        Registration::factory()->count(2)->accepted()->for($upcoming)->create();
        Registration::factory()->refused()->for($upcoming)->create();         // ne compte pas
        Registration::factory()->count(3)->for($user)->create();              // ses propres inscriptions

        $this->actingAs($user)->get(route('profile.delete'))
            ->assertOk()
            ->assertViewHas('eventsCount', 2)
            ->assertViewHas('participantsCount', 2)
            ->assertViewHas('registrationsCount', 3)
            ->assertSee('Supprimer définitivement mon compte');
    }

    public function test_la_suppression_annule_les_evenements_a_venir_mais_pas_les_passes(): void
    {
        $user = User::factory()->create();
        $upcoming = Event::factory()->for($user, 'host')->create();
        $empty = Event::factory()->for($user, 'host')->create();
        $past = Event::factory()->for($user, 'host')->startingAt(now()->subWeek())->create();
        Registration::factory()->accepted()->for($upcoming)->create();

        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect(route('home'));

        $this->assertSame(Event::STATUS_CANCELLED, $upcoming->refresh()->status);
        $this->assertSame(Event::STATUS_CANCELLED, $empty->refresh()->status);
        $this->assertSame(Event::STATUS_OPEN, $past->refresh()->status);
    }

    public function test_la_suppression_retire_les_inscriptions_et_les_demandes_en_attente(): void
    {
        $user = User::factory()->create();
        Registration::factory()->count(2)->for($user)->create();
        Registration::factory()->for($user)->for(Event::factory()->startingAt(now()->subWeek()))->create();
        $other = Registration::factory()->create();
        GameRequest::factory()->for($user)->create();
        $approved = GameRequest::factory()->approved()->for($user)->create();

        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password']);

        $this->assertSame(0, Registration::where('user_id', $user->id)->count());
        $this->assertModelExists($other);
        $this->assertSame(0, GameRequest::where('status', GameRequest::STATUS_PENDING)->count());
        $this->assertModelExists($approved);
    }

    public function test_les_commentaires_sont_conserves(): void
    {
        $user = User::factory()->create();
        $comment = Comment::factory()->for($user)->create();

        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password']);

        $this->assertModelExists($comment);
        $this->assertSame('Utilisateur supprimé', $comment->refresh()->user->name);
    }

    public function test_le_profil_est_anonymise(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password']);

        $user->refresh();
        $this->assertSame('Utilisateur supprimé', $user->name);
        $this->assertSame('deleted-'.$user->id.'@example.invalid', $user->email);
        $this->assertNull($user->city);
        $this->assertFalse($user->is_admin);
        $this->assertNotNull($user->anonymized_at);
        $this->assertTrue($user->isAnonymized());
    }

    public function test_l_utilisateur_est_deconnecte_et_ne_peut_plus_se_connecter(): void
    {
        $user = User::factory()->create();
        $email = $user->email;

        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('status');

        $this->assertGuest();
        $this->assertFalse(Auth::attempt(['email' => $email, 'password' => 'password']));
        $this->assertFalse(Auth::attempt(['email' => $user->refresh()->email, 'password' => 'password']));
    }

    public function test_un_mauvais_mot_de_passe_est_refuse(): void
    {
        $user = User::factory()->create();
        $event = Event::factory()->for($user, 'host')->create();

        $this->actingAs($user)->from(route('profile.delete'))
            ->delete(route('profile.destroy'), ['password' => 'mauvais'])
            ->assertRedirect(route('profile.delete'))
            ->assertSessionHasErrors('password');

        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->refresh()->anonymized_at);
        $this->assertSame(Event::STATUS_OPEN, $event->refresh()->status);
    }
}
