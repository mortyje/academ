<?php

namespace App\Repositories;

use App\Models\CourseContent;
use Illuminate\Support\Str;

class CourseContentRepository
{
    public function findByCourseId(string $courseId, string $groupId): ?CourseContent
    {
        return CourseContent::query()
            ->where('course_id', $courseId)
            ->where('group_id', $groupId)
            ->first();
    }

    public function findForRead(string $courseId, string $groupId): ?CourseContent
    {
        return $this->findByCourseId($courseId, $groupId);
    }

    public function addModule(string $courseId, string $title, string $groupId): array
    {
        $content = $this->resolveContentForWrite($courseId, $groupId, true);

        $newModule = [
            'id' => (string) Str::uuid(),
            'title' => $title,
            'lessons' => [],
        ];

        $modules = $content->modules;
        $modules[] = $newModule;

        $content->update(['modules' => $modules]);

        return $newModule;
    }

    public function updateModule(string $courseId, string $moduleId, string $title, string $groupId): ?array
    {
        $content = $this->resolveContentForWrite($courseId, $groupId, false);

        if (!$content) {
            return null;
        }

        $modules = $content->modules;
        $updatedModule = false;

        foreach ($modules as &$module) {
            if ($module['id'] === $moduleId) {
                $module['title'] = $title;
                $updatedModule = $module;
                break;
            }
        }
        unset($module);

        if (!$updatedModule) {
            return null;
        }

        $content->update(['modules' => $modules]);

        return $updatedModule;
    }

    public function deleteModule(string $courseId, string $moduleId, string $groupId): bool
    {
        $content = $this->resolveContentForWrite($courseId, $groupId, false);

        if (!$content) {
            return false;
        }

        $modules = $content->modules;
        $moduleWasDeleted = false;

        foreach ($modules as $index => $module) {
            if ($module['id'] === $moduleId) {
                array_splice($modules, $index, 1);
                $moduleWasDeleted = true;
                break;
            }
        }

        if (!$moduleWasDeleted) {
            return false;
        }

        $content->update(['modules' => $modules]);

        return true;
    }

    public function addLesson(
        string $courseId,
        string $moduleId,
        array $data,
        string $groupId,
    ): ?array {
        $content = $this->resolveContentForWrite($courseId, $groupId, false);

        if (!$content) {
            return null;
        }

        $modules = $content->modules;
        $lesson = null;

        foreach ($modules as &$module) {
            if ($module['id'] === $moduleId) {
                $lesson = [
                    'id' => (string) Str::uuid(),
                    'title' => $data['title'],
                    'type' => $data['type'],
                    'video_key' => $data['type'] === 'video' ? ($data['video_key'] ?? null) : null,
                    'content' => $data['type'] === 'theory' ? ($data['content'] ?? null) : null,
                    'test_id' => $data['type'] === 'test' ? ($data['test_id'] ?? null) : null,
                ];

                $module['lessons'][] = $lesson;
                break;
            }
        }
        unset($module);

        if (!$lesson) {
            return null;
        }

        $content->update(['modules' => $modules]);

        return $lesson;
    }

    public function updateLesson(string $courseId, string $lessonId, array $data, string $groupId): ?array
    {
        $content = $this->resolveContentForWrite($courseId, $groupId, false);

        if (!$content) {
            return null;
        }

        $modules = $content->modules;
        $updatedLesson = null;

        foreach ($modules as &$module) {
            if (!isset($module['lessons']) || !is_array($module['lessons'])) {
                continue;
            }

            foreach ($module['lessons'] as &$lesson) {
                if ($lesson['id'] === $lessonId) {
                    if (isset($data['title'])) {
                        $lesson['title'] = $data['title'];
                    }

                    if (isset($data['type'])) {
                        $lesson['type'] = $data['type'];
                    }

                    $lessonType = $lesson['type'] ?? 'video';

                    if ($lessonType === 'video') {
                        if (array_key_exists('video_key', $data)) {
                            $lesson['video_key'] = $data['video_key'];
                        }

                        $lesson['content'] = null;
                        $lesson['test_id'] = null;
                    } elseif ($lessonType === 'theory') {
                        if (array_key_exists('content', $data)) {
                            $lesson['content'] = $data['content'];
                        }

                        $lesson['video_key'] = null;
                        $lesson['test_id'] = null;
                    } elseif ($lessonType === 'test') {
                        if (array_key_exists('test_id', $data)) {
                            $lesson['test_id'] = $data['test_id'];
                        }

                        $lesson['video_key'] = null;
                        $lesson['content'] = null;
                    }

                    $updatedLesson = $lesson;
                    break 2;
                }
            }
        }
        unset($lesson, $module);

        if (!$updatedLesson) {
            return null;
        }

        $content->update(['modules' => $modules]);

        return $updatedLesson;
    }

    public function deleteLesson(string $courseId, string $lessonId, string $groupId): bool
    {
        $content = $this->resolveContentForWrite($courseId, $groupId, false);
        if (!$content) {
            return false;
        }

        $modules = $content->modules;
        $lessonFound = false;

        foreach ($modules as &$module) {
            if (!isset($module['lessons']) || !is_array($module['lessons'])) {
                continue;
            }

            foreach ($module['lessons'] as $index => $lesson) {
                if ($lesson['id'] === $lessonId) {
                    array_splice($module['lessons'], $index, 1);
                    $lessonFound = true;
                    break 2;
                }
            }
        }
        unset($module);

        if (!$lessonFound) {
            return false;
        }

        $content->update(['modules' => $modules]);

        return true;
    }

    private function resolveContentForWrite(
        string $courseId,
        string $groupId,
        bool $createIfMissing,
    ): ?CourseContent {
        $groupContent = $this->findByCourseId($courseId, $groupId);
        if ($groupContent) {
            return $groupContent;
        }

        if (!$createIfMissing) {
            return null;
        }

        return CourseContent::create([
            'course_id' => $courseId,
            'group_id' => $groupId,
            'modules' => [],
        ]);
    }
}
