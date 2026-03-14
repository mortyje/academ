<?php

namespace App\Repositories\Contracts;

use App\Models\Group;
use Illuminate\Pagination\LengthAwarePaginator;

interface GroupRepositoryInterface
{
    /**
     * Get all courses with filters and pagination
     */
    public function getAllPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Find course by ID
     */
    public function findById(string $id): ?Group;

    /**
     * Create new course
     */
    public function create(array $data): Group;

    /**
     * Update existing course
     */
    public function update(string $id, array $data): ?Group;

    /**
     * Delete course
     */
    public function delete(string $id): void;

    /**
     * Check whether teacher owns at least one group in course
     */
    public function existsByCourseAndTeacher(string $courseId, string $teacherId): bool;

    /**
     * Get distinct course IDs for teacher groups
     *
     * @return array<int, string>
     */
    public function courseIdsByTeacher(string $teacherId): array;
}
