<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventSession>
 */
class EventSessionFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->addDays(fake()->numberBetween(5, 40))->setTime(19, 0);

        return [
            'event_id' => Event::factory(),
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHours(4),
        ];
    }

    public function past(): static
    {
        return $this->state(function () {
            $start = now()->subDays(fake()->numberBetween(3, 60))->setTime(19, 0);

            return ['starts_at' => $start, 'ends_at' => $start->copy()->addHours(4)];
        });
    }

    public function upcoming(): static
    {
        return $this->state(function () {
            $start = now()->addDays(fake()->numberBetween(5, 40))->setTime(19, 0);

            return ['starts_at' => $start, 'ends_at' => $start->copy()->addHours(4)];
        });
    }
}
