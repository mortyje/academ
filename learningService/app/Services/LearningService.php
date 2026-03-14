<?php

namespace App\Services;

use App\DTOs\CreateLessonDTO;
use App\DTOs\UpdateLessonDTO;
use App\Events\CourseStructureUpdated;
use App\Models\CourseContent;
use App\Repositories\CourseContentRepository;
use Illuminate\Support\Facades\Storage;

readonly class LearningService
{
    public function __construct(
        private CacheService $cacheService,
        private CourseContentRepository $courseContentRepository,
    ){}

    public function getCourseStructure(string $courseId, string $groupId): ?CourseContent
    {
        return $this->cacheService->getCourseStructure($courseId, $groupId);
    }

    public function getLesson(string $courseId, string $lessonId, string $groupId): ?array
    {
        $content = $this->cacheService->getCourseStructure($courseId, $groupId);

        if(!$content) {
            return null;
        }

        $foundLesson = collect($content->modules)
            ->pluck('lessons')
            ->flatten(1)
            ->firstWhere('id', $lessonId);

        if(!$foundLesson) {
            return null;
        }

        if ($foundLesson['type'] === 'video' && !empty($foundLesson['video_key'])) {
            $foundLesson['video_url'] = Storage::disk('s3-public')
                ->temporaryUrl($foundLesson['video_key'], now()->addMinutes(15));
        }

        return $foundLesson;
    }

    public function createModule(string $courseId, string $title, string $groupId): array
    {
        $newModule = $this->courseContentRepository->addModule($courseId, $title, $groupId);

        $this->cacheService->invalidateCourseStructure($courseId, $groupId);
        $this->publishStructureUpdate($courseId, $groupId);

        return $newModule;
    }

    public function updateModule(string $courseId, string $moduleId, string $title, string $groupId): ?array
    {
        $updatedModule = $this->courseContentRepository->updateModule($courseId, $moduleId, $title, $groupId);

        if(!$updatedModule) {
            return null;
        }

        $this->cacheService->invalidateCourseStructure($courseId, $groupId);
        $this->publishStructureUpdate($courseId, $groupId);

        return $updatedModule;
    }

    public function deleteModule(string $courseId, string $moduleId, string $groupId): bool
    {
        $deletedModule = $this->courseContentRepository->deleteModule($courseId, $moduleId, $groupId);

        if(!$deletedModule) {
            return false;
        }

        $this->cacheService->invalidateCourseStructure($courseId, $groupId);
        $this->publishStructureUpdate($courseId, $groupId);

        return true;
    }

    public function createLesson(string $courseId, string $moduleId, CreateLessonDTO $dto, string $groupId): ?array
    {
        $newLesson = $this->courseContentRepository->addLesson($courseId, $moduleId, $dto->toArray(), $groupId);

        if (!$newLesson) {
            return null;
        }

        $this->cacheService->invalidateCourseStructure($courseId, $groupId);
        $this->publishStructureUpdate($courseId, $groupId);

        return $newLesson;
    }

    public function updateLesson(string $courseId, string $lessonId, UpdateLessonDTO $dto, string $groupId): ?array
    {
        $updatedLesson = $this->courseContentRepository->updateLesson($courseId, $lessonId, $dto->toArray(), $groupId);

        if(!$updatedLesson) {
            return null;
        }

        $this->cacheService->invalidateCourseStructure($courseId, $groupId);
        $this->publishStructureUpdate($courseId, $groupId);

        return $updatedLesson;
    }

    public function deleteLesson(string $courseId, string $lessonId, string $groupId): bool
    {
        $deleted = $this->courseContentRepository->deleteLesson($courseId, $lessonId, $groupId);

        if ($deleted) {
            $this->cacheService->invalidateCourseStructure($courseId, $groupId);
            $this->publishStructureUpdate($courseId, $groupId);
        }

        return $deleted;
    }

    private function publishStructureUpdate(string $courseId, string $groupId): void
    {
        $content = $this->courseContentRepository->findByCourseId($courseId, $groupId);

        if (!$content) {
            return;
        }

        event(new CourseStructureUpdated(
            courseId: $courseId,
            groupId: $groupId,
            modules: $content->modules ?? [],
        ));
    }
}
