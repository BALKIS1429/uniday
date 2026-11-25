<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationSettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'exam_reminder' => $this->exam_reminder,
            'assignment_reminder' => $this->assignment_reminder,
            'overdue_reminder' => $this->overdue_reminder,
            'study_session_reminder' => $this->study_session_reminder,
            'daily_planning_reminder' => $this->daily_planning_reminder,
            'notifications_enabled' => $this->notifications_enabled,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
