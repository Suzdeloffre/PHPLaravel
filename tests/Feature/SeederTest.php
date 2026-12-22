<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_seeder_complet_cree_l_administrateur_et_les_comptes_de_demo(): void
    {
        config(['app.admin.email' => 'admin@test.local', 'app.admin.password' => 'secret-admin']);

        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@test.local')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->is_admin);
        $this->assertNotNull($admin->email_verified_at);

        foreach (['hote', 'joueur', 'nouveau'] as $name) {
            $this->assertNotNull(User::where('email', "$name@example.com")->first()?->email_verified_at);
        }
        $this->assertNull(User::where('email', 'nonverifie@example.com')->firstOrFail()->email_verified_at);
        $this->assertSame(1, User::where('is_admin', true)->count());
        $this->assertGreaterThan(0, Event::whereNotNull('series_id')->count());
    }

    public function test_l_admin_seeder_est_rejouable_sans_doublon(): void
    {
        config(['app.admin.email' => 'admin@test.local', 'app.admin.password' => 'secret-admin']);

        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $this->assertSame(1, User::where('email', 'admin@test.local')->count());
    }
}
