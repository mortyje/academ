<?php

namespace App\Repositories;

use App\Models\CourseEnrollment;
use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class EnrollmentRepository implements EnrollmentRepositoryInterface
{

    public function getAllPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = CourseEnrollment::query();

        if (isset($filters['student_id'])) {
            $query->where('student_id', $filters['student_id']);
        }

        if (isset($filters['course_id'])) {
            $query->where('course_id', $filters['course_id']);
        }

        if (isset($filters['group_id'])) {
            $query->where('group_id', $filters['group_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', 'regexp', '/^' . preg_quote($filters['status'], '/') . '$/i');
        }

        return $query->paginate($perPage);
    }

    public function findById(string $id): ?CourseEnrollment
    {
        $enrollment = CourseEnrollment::find($id);

        if (!$enrollment) {
            return null;
        }

        assert($enrollment instanceof CourseEnrollment);

        return $enrollment;
    }

    public function create(array $data): CourseEnrollment
    {
        $enrollment = CourseEnrollment::create($data);

        $enrollment = CourseEnrollment::where('student_id', $data['student_id'])
            ->where('course_id', $data['course_id'])
            ->where('group_id', $data['group_id'])
            ->where('created_at', $enrollment->created_at)
            ->first();

        if (!$enrollment) {
            throw new \RuntimeException('Failed to retrieve created enrollment');
        }

        return $enrollment;
    }

    public function update(string $id, array $data): ?CourseEnrollment
    {
        $enrollment = CourseEnrollment::find($id);

        if (!$enrollment) {
            return null;
        }

        assert($enrollment instanceof CourseEnrollment);

        $enrollment->update($data);
        $enrollment->refresh();

        return $enrollment;
    }

    public function delete(string $id): void
    {
        $enrollment = CourseEnrollment::find($id);
        $enrollment?->delete();
    }

    public function existsByStudentAndCourse(string $studentId, string $courseId, array $statuses): bool
    {
        return CourseEnrollment::where('student_id', $studentId)
            ->where('course_id', $courseId)
            ->whereIn('status', $statuses)
            ->exists();
    }
}
