<?php

namespace Database\Factories;

use App\Models\StudyAvailability;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudyAvailabilityFactory extends Factory
{
    protected $model = StudyAvailability::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'weekday' => $this->faker->numberBetween(1, 7),
            'start_time' => '08:00',
            'end_time' => '12:00',
        ];
    }
}
