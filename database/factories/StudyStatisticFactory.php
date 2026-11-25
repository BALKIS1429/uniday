<?php

namespace Database\Factories;

use App\Models\StudyStatistic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudyStatisticFactory extends Factory
{
    protected $model = StudyStatistic::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'stat_date' => $this->faker->dateBetween('-30 days', 'today'),
            'total_study_minutes' => $this->faker->numberBetween(0, 480),
            'sessions_count' => $this->faker->numberBetween(0, 10),
            'completed_tasks' => $this->faker->numberBetween(0, 5),
            'pending_tasks' => $this->faker->numberBetween(0, 5),
        ];
    }
}
