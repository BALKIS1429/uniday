<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExamFactory extends Factory
{
    protected $model = Exam::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'subject_id' => Subject::factory(),
            'exam_date' => $this->faker->dateBetween('today', '+60 days'),
            'exam_time' => $this->faker->time('H:i'),
            'exam_type' => $this->faker->randomElement(['written', 'practical', 'oral']),
            'notes' => null,
        ];
    }
}
