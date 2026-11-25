<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubjectResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'color' => $this->color,
            'difficulty' => $this->difficulty,
            'notes' => $this->notes,
            'chapters_count' => $this->whenCounted('chapters'),
            'chapters' => $this->whenLoaded('chapters', fn () => $this->chapters->map(fn ($chapter) => [
                'id' => $chapter->id,
                'title' => $chapter->title,
                'estimated_minutes' => $chapter->estimated_minutes,
                'progress_percentage' => $chapter->progress_percentage,
                'position' => $chapter->position,
                'notes' => $chapter->notes,
            ])),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
