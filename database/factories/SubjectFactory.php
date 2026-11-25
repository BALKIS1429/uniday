<?php

namespace Database\Factories;

use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubjectFactory extends Factory
{
    protected $model = Subject::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => $this->faker->word(),
            'description' => $this->faker->sentence(),
            'color' => $this->faker->randomElement(['#7B61FF', '#4A90E2', '#FF9800', '#4CAF50', '#F44336']),
            'difficulty' => $this->faker->randomElement(['easy', 'medium', 'hard']),
            'notes' => null,
        ];
    }
}
