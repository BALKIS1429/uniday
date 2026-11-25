<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'stat_date', 'total_study_minutes', 'sessions_count', 'completed_tasks', 'pending_tasks'])]
class StudyStatistic extends Model
{
    protected function casts(): array
    {
        return [
            'stat_date' => 'date',
            'total_study_minutes' => 'integer',
            'sessions_count' => 'integer',
            'completed_tasks' => 'integer',
            'pending_tasks' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
