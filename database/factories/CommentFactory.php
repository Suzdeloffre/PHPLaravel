<?php

namespace Database\Factories;

use App\Models\Comment;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    private const BODIES = [
        'Je serai là, merci pour l\'organisation !',
        'Est-ce qu\'il reste de la place pour un ami ?',
        'Faut-il apporter quelque chose ?',
        'Super soirée la dernière fois, vivement la prochaine.',
        'Je risque d\'arriver avec un quart d\'heure de retard.',
        'Quel est le niveau attendu ?',
    ];

    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'user_id' => User::factory(),
            'body' => fake()->randomElement(self::BODIES),
        ];
    }
}
