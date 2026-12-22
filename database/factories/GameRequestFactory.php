<?php

namespace Database\Factories;

use App\Models\GameRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GameRequest>
 */
class GameRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => ucfirst(fake()->words(2, true)),
            'status' => GameRequest::STATUS_PENDING,
        ];
    }

    public function approved(): static
    {
        return $this->state(['status' => GameRequest::STATUS_APPROVED]);
    }

    public function rejected(): static
    {
        return $this->state(['status' => GameRequest::STATUS_REJECTED]);
    }
}
