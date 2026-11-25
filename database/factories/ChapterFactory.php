<?php

namespace Database\Factories;

use App\Models\Chapter;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChapterFactory extends Factory
{
    protected $model = Chapter::class;

    public function definition(): array
    {
        return [
            'subject_id' => Subject::factory(),
            'title' => $this->faker->sentence(),
            'estimated_minutes' => $this->faker->numberBetween(15, 180),
            'progress_percentage' => $this->faker->numberBetween(0, 100),
            'position' => $this->faker->numberBetween(1, 10),
            'notes' => null,
        ];
    }
}
