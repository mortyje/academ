<?php

namespace App\Services;

use App\DTOs\Course\CreateCourseDTO;
use App\DTOs\Course\UpdateCourseDTO;
use App\Models\Course;
use App\Repositories\Contracts\CourseRepositoryInterface;
use App\Repositories\Contracts\GroupRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

readonly class CourseService
{
    public function __construct(
        private CourseRepositoryInterface $courseRepository,
        private GroupRepositoryInterface $groupRepository,
        private CacheService $cacheService,
    ) {}

    public function getAllCourses(
        ?string $subject,
        ?string $examType,
        int $perPage,
        ?string $viewerRole = null,
        ?string $viewerId = null,
    ): LengthAwarePaginator
    {
        $filters = [];
        $normalizedSubject = is_string($subject) ? trim($subject) : '';
        if ($normalizedSubject !== '') {
            $filters['subject'] = $normalizedSubject;
        }

        $normalizedExamType = is_string($examType) ? trim($examType) : '';
        if ($normalizedExamType !== '') {
            $filters['exam_type'] = $normalizedExamType;
        }

        $teacherScopeId = $this->resolveTeacherScope($viewerRole, $viewerId);
        if ($teacherScopeId !== null) {
            $filters['teacher_id'] = $teacherScopeId;
            $filters['course_ids'] = $this->groupRepository->courseIdsByTeacher($teacherScopeId);
        }

        $cacheKey = $this->cacheService->generateListKey(
            config('cache.keys.course_list'),
            $filters,
            $perPage
        );

        return $this->cacheService->rememberWithTag(
            config('cache.tags.courses_list'),
            $cacheKey,
            config('cache.ttl.course_list'),
            fn() => $this->courseRepository->getAllPaginated($filters, $perPage)
        );
    }

    public function getCourseById(string $courseId, ?string $viewerRole = null, ?string $viewerId = null): Course
    {
        $teacherScopeId = $this->resolveTeacherScope($viewerRole, $viewerId);
        if ($teacherScopeId !== null && !$this->groupRepository->existsByCourseAndTeacher($courseId, $teacherScopeId)) {
            throw new ModelNotFoundException('Course not found');
        }

        $cacheKey = config('cache.keys.course') . $courseId;

        $course = Cache::remember(
            $cacheKey,
            config('cache.ttl.course'),
            fn() => $this->courseRepository->findById($courseId)
        );

        if (!$course) {
            throw new ModelNotFoundException('Course not found');
        }

        return $course;
    }

    public function create(CreateCourseDTO $dto): Course
    {
        $course = $this->courseRepository->create($dto->toArray());

        $this->cacheService->flushByTag(config('cache.tags.courses_list'));

        return $course;
    }

    public function update(string $courseId, UpdateCourseDTO $dto): Course
    {
        $course = $this->courseRepository->update($courseId, $dto->toArray());

        if (!$course) {
            throw new ModelNotFoundException('Course not found');
        }

        Cache::forget(config('cache.keys.course') . $courseId);
        $this->cacheService->flushByTag(config('cache.tags.courses_list'));

        return $course;
    }

    public function delete(string $courseId): void
    {
        $course = $this->courseRepository->findById($courseId);

        if (!$course) {
            throw new ModelNotFoundException('Course not found');
        }

        $this->courseRepository->delete($courseId);

        Cache::forget(config('cache.keys.course') . $courseId);
        $this->cacheService->flushByTag(config('cache.tags.courses_list'));
    }

    private function resolveTeacherScope(?string $viewerRole, ?string $viewerId): ?string
    {
        if ($viewerRole !== 'teacher') {
            return null;
        }

        $normalizedUserId = trim((string) $viewerId);
        if ($normalizedUserId === '') {
            throw new ModelNotFoundException('Course not found');
        }

        return $normalizedUserId;
    }
}
