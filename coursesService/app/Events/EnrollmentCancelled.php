<?php

namespace App\Events;

use App\Models\CourseEnrollment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EnrollmentCancelled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public string $student_id,
        public string $course_id,
        public string $group_id,
    ) {}
}
