<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\Attempt\StartAttemptDTO;
use App\Models\BlockedGroup;
use App\Models\CourseLessonProjection;
use App\Models\DeletedUser;
use App\Models\UserCourseRestriction;

class StudentTestAccessService
{
    public function assertCanAccess(StartAttemptDTO $dto): CourseLessonProjection
    {
        if (! $dto->lessonId) {
            ApiErrorService::throw('Lesson not found', 404);
        }

        $projection = CourseLessonProjection::query()
            ->where('lesson_id', $dto->lessonId)
            ->first();

        if (! $projection || ! $projection->is_active || $projection->type !== 'test' || $projection->test_id !== $dto->testId) {
            ApiErrorService::throw('Lesson not found', 404);
        }

        if (is_string($projection->group_id) && $projection->group_id !== '') {
            if (! $dto->groupId || $dto->groupId !== $projection->group_id) {
                ApiErrorService::throw('Lesson not found', 404);
            }
        }

        if (DeletedUser::query()->where('user_id', $dto->userId)->exists()) {
            ApiErrorService::throw('User is deleted', 403);
        }

        if ($dto->groupId && BlockedGroup::query()->where('group_id', $dto->groupId)->exists()) {
            ApiErrorService::throw('Group is blocked', 403);
        }

        $restricted = UserCourseRestriction::query()
            ->where('user_id', $dto->userId)
            ->where('course_id', $projection->course_id)
            ->where('can_start_attempts', false)
            ->exists();

        if ($restricted) {
            ApiErrorService::throw('Enrollment is inactive', 403);
        }

        return $projection;
    }
}
