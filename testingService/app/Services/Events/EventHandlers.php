<?php

namespace App\Services\Events;

use App\Models\Attempt;
use App\Models\BlockedGroup;
use App\Models\DeletedUser;
use App\Models\UserCourseRestriction;

readonly class EventHandlers
{
    public function __construct(
        private ProjectionUpdater $projectionUpdater,
    ) {}

    public function onLearningCourseStructureUpdated(array $payload): void
    {
        $courseId = (string) ($payload['course_id'] ?? '');
        $groupId = (string) ($payload['group_id'] ?? '');
        $modules = $payload['modules'] ?? [];
        $updatedAt = (string) ($payload['updated_at'] ?? now()->toIso8601String());

        if ($courseId === '' || $groupId === '' || !is_array($modules)) {
            return;
        }

        $this->projectionUpdater->syncCourseStructure($courseId, $groupId, $modules, $updatedAt);
    }

    public function onAuthUserDeleted(array $payload): void
    {
        $userId = (string) ($payload['user_id'] ?? '');
        if ($userId === '') {
            return;
        }

        DeletedUser::query()->updateOrCreate(
            ['user_id' => $userId],
            ['deleted_at' => now()],
        );

        Attempt::query()->where('user_id', $userId)->where('status', 'in_progress')->update([
            'status' => 'expired',
            'submitted_at' => now(),
        ]);
    }

    public function onCoursesEnrollmentChanged(array $payload): void
    {
        $userId = (string) ($payload['student_id'] ?? $payload['user_id'] ?? '');
        $courseId = (string) ($payload['course_id'] ?? '');
        $status = (string) ($payload['status'] ?? '');

        if ($userId === '' || $courseId === '' || $status === '') {
            return;
        }

        if (!in_array($status, ['excluded', 'cancelled', 'inactive'], true)) {
            return;
        }

        UserCourseRestriction::query()->updateOrCreate(
            ['user_id' => $userId, 'course_id' => $courseId],
            [
                'can_start_attempts' => false,
                'reason' => 'enrollment_excluded',
                'updated_at' => now(),
            ],
        );
    }

    public function onCoursesGroupDeleted(array $payload): void
    {
        $groupId = (string) ($payload['group_id'] ?? '');
        if ($groupId === '') {
            return;
        }

        BlockedGroup::query()->updateOrCreate(
            ['group_id' => $groupId],
            ['blocked_at' => now()],
        );

        Attempt::query()->where('group_id', $groupId)->where('status', 'in_progress')->update([
            'status' => 'expired',
            'submitted_at' => now(),
        ]);
    }
}
