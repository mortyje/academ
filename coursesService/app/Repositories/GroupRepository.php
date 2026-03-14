<?php

namespace App\Repositories;

use App\Models\Group;
use App\Repositories\Contracts\GroupRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class GroupRepository implements GroupRepositoryInterface
{

    public function getAllPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Group::query();

        if (isset($filters['course_id'])) {
            $query->where(
                'course_id',
                'regexp',
                '/^' . preg_quote($filters['course_id'], '/') . '$/i');
        }

        if (isset($filters['status'])) {
            $query->where(
                'status',
                'regexp',
                '/^' . preg_quote($filters['status'], '/') . '$/i');
        }

        if (isset($filters['teacher_id'])) {
            $query->where(
                'teacher_id',
                'regexp',
                '/^' . preg_quote($filters['teacher_id'], '/') . '$/i');
        }

        return $query->paginate($perPage);
    }

    public function findById(string $id): ?Group
    {
        $group = Group::find($id);

        if (!$group) {
            return null;
        }

        assert($group instanceof Group);

        return $group;
    }

    public function create(array $data): Group
    {
        return Group::create($data);
    }

    public function update(string $id, array $data): ?Group
    {
        $group = Group::find($id);

        if (!$group) {
            return null;
        }

        assert($group instanceof Group);

        $group->update($data);
        $group->refresh();

        return $group;
    }

    public function delete(string $id): void
    {
        $group = Group::find($id);

        $group?->delete();
    }

    public function existsByCourseAndTeacher(string $courseId, string $teacherId): bool
    {
        return Group::query()
            ->where('course_id', $courseId)
            ->where('teacher_id', $teacherId)
            ->exists();
    }

    public function courseIdsByTeacher(string $teacherId): array
    {
        $normalizedTeacherId = trim($teacherId);
        if ($normalizedTeacherId === '') {
            return [];
        }

        $courseIds = Group::query()
            ->where('teacher_id', $normalizedTeacherId)
            ->pluck('course_id')
            ->filter(static fn ($courseId): bool => is_string($courseId) && trim($courseId) !== '')
            ->map(static fn (string $courseId): string => trim($courseId))
            ->unique()
            ->values()
            ->all();

        sort($courseIds);

        return $courseIds;
    }
}
