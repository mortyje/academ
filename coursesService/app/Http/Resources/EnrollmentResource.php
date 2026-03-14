<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->_id,
            'student_id' => $this->student_id,
            'course_id' => $this->course_id,
            'group_id' => $this->group_id,
            'enrollment_date' => $this->enrollment_date,
            'status' => $this->status,
            'progress' => $this->progress,
            'completed_at' => $this->completed_at,
            'payment_id' => $this->payment_id,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
