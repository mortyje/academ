<?php

namespace App\Repositories\Contracts;

use App\Models\CourseEnrollment;
use Illuminate\Pagination\LengthAwarePaginator;

interface EnrollmentRepositoryInterface
{
    public function getAllPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator;
    public function findById(string $id): ?CourseEnrollment;
    public function create(array $data): CourseEnrollment;
    public function update(string $id, array $data): ?CourseEnrollment;
    public function delete(string $id): void;
    public function existsByStudentAndCourse(string $studentId, string $courseId, array $statuses): bool;
}
