<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EnrollmentCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public string $student_id,
        public string $course_id,
        public string $group_id,
    ) {}
}
