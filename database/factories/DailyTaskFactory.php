<?php

namespace Database\Factories;

use App\Models\DailyTask;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DailyTaskFactory extends Factory
{
    protected $model = DailyTask::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => $this->faker->sentence(),
            'description' => $this->faker->sentence(),
            'task_date' => $this->faker->dateBetween('today', '+7 days'),
            'priority' => $this->faker->randomElement(['low', 'medium', 'high']),
            'is_completed' => $this->faker->boolean(),
        ];
    }
}
