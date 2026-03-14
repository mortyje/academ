<?php

namespace App\Repositories\Contracts;

use App\Models\Course;
use Illuminate\Pagination\LengthAwarePaginator;

interface CourseRepositoryInterface
{
    /**
     * Get all courses with filters and pagination
     */
    public function getAllPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Find course by ID
     */
    public function findById(string $id): ?Course;

    /**
     * Create new course
     */
    public function create(array $data): Course;

    /**
     * Update existing course
     */
    public function update(string $id, array $data): ?Course;

    /**
     * Delete course
     */
    public function delete(string $id): void;
}
