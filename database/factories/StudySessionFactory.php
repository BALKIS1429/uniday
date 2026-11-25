<?php

namespace Database\Factories;

use App\Models\Chapter;
use App\Models\Exam;
use App\Models\StudySession;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudySessionFactory extends Factory
{
    protected $model = StudySession::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'subject_id' => Subject::factory(),
            'chapter_id' => Chapter::factory(),
            'exam_id' => Exam::factory(),
            'title' => $this->faker->sentence(),
            'session_date' => $this->faker->dateBetween('today', '+30 days'),
            'start_time' => $this->faker->time('H:i'),
            'duration_minutes' => $this->faker->numberBetween(15, 180),
            'status' => $this->faker->randomElement(['planned', 'completed', 'cancelled']),
            'notes' => null,
            'origin' => 'manual',
            'generation_id' => null,
            'postponed_at' => null,
            'superseded_at' => null,
        ];
    }
}
