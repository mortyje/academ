<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CourseStructureUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public string $courseId,
        public string $groupId,
        public array $modules,
    ) {}
}
