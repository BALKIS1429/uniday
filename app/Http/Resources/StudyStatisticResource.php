<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudyStatisticResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'stat_date' => $this->stat_date?->toDateString(),
            'total_study_minutes' => $this->total_study_minutes,
            'sessions_count' => $this->sessions_count,
            'completed_tasks' => $this->completed_tasks,
            'pending_tasks' => $this->pending_tasks,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
