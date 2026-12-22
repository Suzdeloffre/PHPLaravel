<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'user_id' => User::factory(),
            'status' => Registration::STATUS_ACCEPTED,
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => Registration::STATUS_PENDING]);
    }

    public function accepted(): static
    {
        return $this->state(['status' => Registration::STATUS_ACCEPTED]);
    }

    public function refused(): static
    {
        return $this->state(['status' => Registration::STATUS_REFUSED]);
    }

    public function withdrawn(): static
    {
        return $this->state(['status' => Registration::STATUS_WITHDRAWN]);
    }

    public function withdrawalRequested(): static
    {
        return $this->state(['status' => Registration::STATUS_WITHDRAWAL_REQUESTED]);
    }
}
