<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Compte dédié à l'administration, identifiants lus dans le .env (§4.1). */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('app.admin.email');
        $password = config('app.admin.password');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD absents du .env : compte administrateur non créé.');

            return;
        }

        $admin = User::updateOrCreate(
            ['email' => $email],
            ['name' => 'Administrateur', 'password' => $password, 'city' => 'Besançon'],
        );

        // is_admin et email_verified_at ne sont pas fillable : forceFill.
        $admin->forceFill(['is_admin' => true, 'email_verified_at' => $admin->email_verified_at ?? now()])->save();
    }
}
