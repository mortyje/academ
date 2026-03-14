<?php

namespace App\Repositories;

use App\Models\Course;
use App\Repositories\Contracts\CourseRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class CourseRepository implements CourseRepositoryInterface
{
    public function getAllPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Course::query();

        if (isset($filters['subject'])) {
            $query->where(
                'subject',
                'regexp',
                '/^' . preg_quote($filters['subject'], '/') . '$/i');
        }

        if (isset($filters['exam_type'])) {
            $query->where(
                'exam_type',
                'regexp',
                '/^' . preg_quote($filters['exam_type'], '/') . '$/i');
        }

        if (array_key_exists('course_ids', $filters) && is_array($filters['course_ids'])) {
            $courseIds = array_values(array_unique(array_filter(
                $filters['course_ids'],
                static fn ($courseId): bool => is_string($courseId) && trim($courseId) !== ''
            )));

            if ($courseIds === []) {
                $query->whereIn('_id', ['__no_matching_course__']);
            } else {
                $query->whereIn('_id', $courseIds);
            }
        }

        return $query->paginate($perPage);
    }

    public function findById(string $id): ?Course
    {
        $course = Course::find($id);

        if (!$course) {
            return null;
        }

        assert($course instanceof Course);

        return $course;
    }

    public function create(array $data): Course
    {
        return Course::create($data);
    }

    public function update(string $id, array $data): ?Course
    {
        $course = Course::find($id);

        if (!$course) {
            return null;
        }

        assert($course instanceof Course);

        $course->update($data);
        $course->refresh();

        return $course;
    }

    public function delete(string $id): void
    {
        $course = Course::find($id);

        $course?->delete();
    }

}
