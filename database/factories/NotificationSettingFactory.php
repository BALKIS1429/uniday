<?php

namespace Database\Factories;

use App\Models\NotificationSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class NotificationSettingFactory extends Factory
{
    protected $model = NotificationSetting::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'exam_reminder' => true,
            'assignment_reminder' => true,
            'overdue_reminder' => true,
            'study_session_reminder' => true,
            'daily_planning_reminder' => true,
            'notifications_enabled' => true,
        ];
    }
}
