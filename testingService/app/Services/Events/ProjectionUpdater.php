<?php

namespace App\Services\Events;

use App\Models\CourseLessonProjection;

class ProjectionUpdater
{
    public function syncCourseStructure(string $courseId, string $groupId, array $modules, string $updatedAt): void
    {
        $activeLessonIds = [];

        foreach ($modules as $module) {
            foreach (($module['lessons'] ?? []) as $lesson) {
                $lessonId = $lesson['id'] ?? null;
                if (!$lessonId) {
                    continue;
                }

                $activeLessonIds[] = $lessonId;

                CourseLessonProjection::query()->updateOrCreate(
                    ['lesson_id' => $lessonId],
                    [
                        'course_id' => $courseId,
                        'group_id' => $groupId,
                        'test_id' => $lesson['test_id'] ?? null,
                        'type' => $lesson['type'] ?? 'video',
                        'is_active' => true,
                        'updated_at' => $updatedAt,
                    ],
                );
            }
        }

        $scopeQuery = CourseLessonProjection::query()
            ->byCourse($courseId)
            ->where('group_id', $groupId);

        $scopeQuery
            ->whereNotIn('lesson_id', $activeLessonIds)
            ->update([
                'is_active' => false,
                'updated_at' => $updatedAt,
            ]);
    }
}
