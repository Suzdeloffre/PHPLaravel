<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([GameSeeder::class, AdminSeeder::class]);

        $users = User::factory(15)->create();

        $this->call(DemoSeeder::class);

        // Évènements aléatoires, hébergés par les utilisateurs aléatoires.
        foreach (range(1, 12) as $i) {
            $state = fake()->randomElement(['oneShot', 'campaign', 'oneShot', 'manual']);
            $host = $users->random();
            $event = Event::factory()->{$state}()->for($host, 'host')->create();

            $players = $users->where('id', '!=', $host->id)->random(fake()->numberBetween(0, 3));
            foreach ($players as $player) {
                Registration::factory()->for($event)->for($player)->create([
                    'status' => $event->acceptance_mode === Event::MODE_MANUAL
                        ? fake()->randomElement([Registration::STATUS_PENDING, Registration::STATUS_ACCEPTED])
                        : Registration::STATUS_ACCEPTED,
                ]);
            }

            if (fake()->boolean(50)) {
                Comment::factory()->for($event)->for($users->random())->create();
            }
        }
    }
}
