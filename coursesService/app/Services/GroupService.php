<?php

namespace App\Services;

use App\DTOs\Group\CreateGroupDTO;
use App\DTOs\Group\UpdateGroupDTO;
use App\Models\Group;
use App\Repositories\Contracts\GroupRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

readonly class GroupService
{
    public function __construct(
        private GroupRepositoryInterface $groupRepository,
        private CacheService $cacheService,
    ) {}

    public function getAllGroups(
        ?string $course_id,
        ?string $status,
        ?string $teacher_id,
        int $perPage,
        ?string $viewerRole = null,
        ?string $viewerId = null,
    ): LengthAwarePaginator
    {
        $filters = [];

        $normalizedCourseId = is_string($course_id) ? trim($course_id) : '';
        if ($normalizedCourseId !== '') {
            $filters['course_id'] = $normalizedCourseId;
        }

        $normalizedStatus = is_string($status) ? trim($status) : '';
        if ($normalizedStatus !== '') {
            $filters['status'] = $normalizedStatus;
        }

        $teacherScopeId = $this->resolveTeacherScope($viewerRole, $viewerId);
        if ($teacherScopeId !== null) {
            $filters['teacher_id'] = $teacherScopeId;
        } else {
            $normalizedTeacherId = is_string($teacher_id) ? trim($teacher_id) : '';
            if ($normalizedTeacherId !== '') {
                $filters['teacher_id'] = $normalizedTeacherId;
            }
        }

        $cacheKey = $this->cacheService->generateListKey(
            config('cache.keys.group_list'),
            $filters,
            $perPage
        );

        return $this->cacheService->rememberWithTag(
            config('cache.tags.groups_list'),
            $cacheKey,
            config('cache.ttl.group_list'),
            fn() => $this->groupRepository->getAllPaginated($filters, $perPage)
        );
    }

    public function getGroupById(string $groupId, ?string $viewerRole = null, ?string $viewerId = null): Group
    {
        $cacheKey = config('cache.keys.group') . $groupId;

        $group = Cache::remember(
            $cacheKey,
            config('cache.ttl.group'),
            fn() => $this->groupRepository->findById($groupId)
        );

        if (!$group) {
            throw new ModelNotFoundException('Group not found');
        }

        $teacherScopeId = $this->resolveTeacherScope($viewerRole, $viewerId);
        if ($teacherScopeId !== null && (string) $group->teacher_id !== $teacherScopeId) {
            throw new ModelNotFoundException('Group not found');
        }

        return $group;
    }

    public function create(CreateGroupDTO $dto): Group
    {
        $group = $this->groupRepository->create($dto->toArray());

        $this->cacheService->flushByTag(config('cache.tags.groups_list'));

        return $group;
    }

    public function update(string $groupId, UpdateGroupDTO $dto): Group
    {
        $group = $this->groupRepository->update($groupId, $dto->toArray());

        if (!$group) {
            throw new ModelNotFoundException('Group not found');
        }

        Cache::forget(config('cache.keys.group') . $groupId);
        $this->cacheService->flushByTag(config('cache.tags.groups_list'));

        return $group;
    }

    public function delete(string $groupId): void
    {
        $group = $this->groupRepository->findById($groupId);

        if (!$group) {
            throw new ModelNotFoundException('Group not found');
        }

        $this->groupRepository->delete($groupId);

        Cache::forget(config('cache.keys.group') . $groupId);
        $this->cacheService->flushByTag(config('cache.tags.groups_list'));
    }

    private function resolveTeacherScope(?string $viewerRole, ?string $viewerId): ?string
    {
        if ($viewerRole !== 'teacher') {
            return null;
        }

        $normalizedUserId = trim((string) $viewerId);
        if ($normalizedUserId === '') {
            throw new ModelNotFoundException('Group not found');
        }

        return $normalizedUserId;
    }
}
