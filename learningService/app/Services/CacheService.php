<?php

namespace App\Services;

use App\Repositories\CourseContentRepository;

readonly class CacheService
{
    public function __construct(
        private CourseContentRepository $courseContentRepository
    ) {}

    public function getCourseStructure(string $courseId, string $groupId)
    {
        return $this->courseContentRepository->findForRead($courseId, $groupId);
    }

    public function invalidateCourseStructure(string $courseId, string $groupId): void
    {
        // Group-scoped content is read directly from storage for consistency.
    }
}
