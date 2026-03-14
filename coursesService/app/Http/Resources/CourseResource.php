<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->_id,
            'subject' => $this->subject,
            'exam_type' => $this->exam_type,
            'title' => $this->title,
            'description' => $this->description,
            'group_ids' => $this->group_ids ?? [],
            'duration_weeks' => $this->duration_weeks,
            'modules' => $this->modules ?? [],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
