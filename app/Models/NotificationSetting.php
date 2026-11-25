<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'exam_reminder', 'assignment_reminder', 'overdue_reminder', 'study_session_reminder', 'daily_planning_reminder', 'notifications_enabled'])]
class NotificationSetting extends Model
{
    protected function casts(): array
    {
        return [
            'exam_reminder' => 'boolean',
            'assignment_reminder' => 'boolean',
            'overdue_reminder' => 'boolean',
            'study_session_reminder' => 'boolean',
            'daily_planning_reminder' => 'boolean',
            'notifications_enabled' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
