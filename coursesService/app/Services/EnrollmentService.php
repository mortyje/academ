<?php

namespace App\Services;
use App\DTOs\CourseEnrollment\CreateEnrollmentDTO;
use App\DTOs\CourseEnrollment\ReserveEnrollmentDTO;
use App\DTOs\CourseEnrollment\UpdateEnrollmentDTO;
use App\Events\EnrollmentCancelled;
use App\Events\EnrollmentCompleted;
use App\Events\EnrollmentCreated;
use App\Models\CourseEnrollment;
use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use App\Repositories\Contracts\GroupRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use RuntimeException;

readonly class EnrollmentService
{
    public function __construct(
        private EnrollmentRepositoryInterface $enrollmentRepository,
        private GroupRepositoryInterface $groupRepository,
        private CacheService $cacheService,
    ) {}

    public function getAllEnrollments(?string $studentId, ?string $courseId, ?string $groupId, ?string $status, int $perPage): LengthAwarePaginator
    {
        $filters = array_filter([
            'student_id' => $studentId,
            'course_id' => $courseId,
            'group_id' => $groupId,
            'status' => $status,
        ]);

        $cacheKey = $this->cacheService->generateListKey(
            config('cache.keys.enrollment_list'),
            $filters,
            $perPage
        );

        return $this->cacheService->rememberWithTag(
            config('cache.tags.enrollments_list'),
            $cacheKey,
            config('cache.ttl.enrollment_list'),
            fn() => $this->enrollmentRepository->getAllPaginated($filters, $perPage)
        );
    }

    public function getEnrollmentById(string $enrollmentId): CourseEnrollment
    {
        $cacheKey = config('cache.keys.enrollment') . $enrollmentId;

        $enrollment = Cache::remember(
            $cacheKey,
            config('cache.ttl.enrollment'),
            fn() => $this->enrollmentRepository->findById($enrollmentId)
        );

        if (!$enrollment) {
            throw new ModelNotFoundException('Enrollment not found');
        }

        return $enrollment;
    }

    public function create(CreateEnrollmentDTO $dto): CourseEnrollment
    {
        $group = $this->groupRepository->findById($dto->groupId);

        if (!$group) {
            throw new ModelNotFoundException('Group not found');
        }

        if ($group->status !== 'enrolling') {
            throw new RuntimeException('Group enrollment is closed');
        }

        if ($group->current_students >= $group->max_students) {
            throw new RuntimeException('Group is full');
        }

        if ($this->enrollmentRepository->existsByStudentAndCourse($dto->studentId, $dto->courseId, ['active', 'completed'])) {
            throw new RuntimeException('Student already enrolled in this course');
        }

        $data = $dto->toArray();
        $data['enrollment_date'] = now();
        $data['status'] = 'active';
        $data['progress'] = 0;

        $enrollment = $this->enrollmentRepository->create($data);

        $group->increment('current_students');

        $this->invalidateEnrollmentCache($enrollment->_id);
        Cache::forget(config('cache.keys.group') . $dto->groupId);
        $this->cacheService->flushByTag(config('cache.tags.groups_list'));

        event(new EnrollmentCreated(
            $enrollment->student_id,
            $enrollment->course_id,
            $enrollment->group_id,
        ));

        return $enrollment;
    }

    public function update(string $enrollmentId, UpdateEnrollmentDTO $dto): CourseEnrollment
    {
        $enrollment = $this->enrollmentRepository->findById($enrollmentId);

        if (!$enrollment) {
            throw new ModelNotFoundException('Enrollment not found');
        }

        $oldStatus = $enrollment->status;

        if ($oldStatus === 'completed' && $dto->status === 'cancelled') {
            throw new RuntimeException('Cannot cancel completed enrollment');
        }

        $data = $dto->toArray();
        $enrollment = $this->enrollmentRepository->update($enrollmentId, $data);

        if ($dto->status === 'cancelled' && $oldStatus === 'active') {
            $group = $this->groupRepository->findById($enrollment->group_id);
            if ($group) {
                $group->decrement('current_students');
                Cache::forget(config('cache.keys.group') . $enrollment->group_id);
            }

            event(new EnrollmentCancelled(
                $enrollment->student_id,
                $enrollment->course_id,
                $enrollment->group_id,
            ));
        }

        if ($dto->progress === 100 && $enrollment->status !== 'completed') {
            $enrollment->status = 'completed';
            $enrollment->completed_at = now();
            $enrollment->save();

            event(new EnrollmentCompleted(
                $enrollment->student_id,
                $enrollment->course_id,
                $enrollment->group_id,
            ));
        }

        $this->invalidateEnrollmentCache($enrollmentId);
        $this->cacheService->flushByTag(config('cache.tags.groups_list'));

        return $enrollment;
    }

    public function delete(string $enrollmentId): void
    {
        $enrollment = $this->enrollmentRepository->findById($enrollmentId);

        if (!$enrollment) {
            throw new ModelNotFoundException('Enrollment not found');
        }

        $groupId = $enrollment->group_id;

        if ($enrollment->status === 'active') {
            $group = $this->groupRepository->findById($groupId);
            $group?->decrement('current_students');
        }

        $this->enrollmentRepository->delete($enrollmentId);

        $this->invalidateEnrollmentCache($enrollmentId);
        Cache::forget(config('cache.keys.group') . $groupId);
        $this->cacheService->flushByTag(config('cache.tags.groups_list'));
    }

    public function reserve(ReserveEnrollmentDTO $dto): array
    {
        $group = $this->groupRepository->findById($dto->groupId);

        if (!$group) {
            throw new ModelNotFoundException('Group not found');
        }

        if ($group->status !== 'enrolling') {
            throw new RuntimeException('Group enrollment is closed');
        }

        if ($this->enrollmentRepository->existsByStudentAndCourse($dto->studentId, $dto->courseId, ['active', 'completed'])) {
            throw new RuntimeException('Student already enrolled in this course');
        }

        $studentReservationKey = 'student_reservation:' . $dto->studentId . ':' . $dto->courseId;
        if (Redis::exists($studentReservationKey)) {
            throw new RuntimeException('You already have an active reservation for this course');
        }

        $reservationPattern = 'reservation:' . $dto->groupId . ':*';
        $existingReservations = Redis::keys($reservationPattern);
        $pendingCount = count($existingReservations);

        $occupiedInMongo = $group->current_students;
        $totalOccupied = $occupiedInMongo + $pendingCount;

        if ($totalOccupied >= $group->max_students) {
            throw new RuntimeException('Group is full');
        }

        $reservationId = (string) Str::uuid();
        $reservationKey = 'reservation:' . $dto->groupId . ':' . $reservationId;

        Redis::setex($reservationKey, 900, json_encode([
            'reservation_id' => $reservationId,
            'student_id' => $dto->studentId,
            'course_id' => $dto->courseId,
            'group_id' => $dto->groupId,
            'created_at' => now()->toIso8601String(),
        ]));

        Redis::setex($studentReservationKey, 900, $reservationId);

        return [
            'reservation_id' => $reservationId,
            'expires_in_seconds' => 900,
            'message' => 'Reservation created. Complete payment within 15 minutes.',
        ];
    }

    public function confirm(string $reservationId, string $paymentId): CourseEnrollment
    {
        $pattern = 'reservation:*:' . $reservationId;
        $keys = Redis::keys($pattern);

        if (empty($keys)) {
            throw new RuntimeException('Reservation expired or not found');
        }

        $reservationKey = $keys[0];
        $reservationData = Redis::get($reservationKey);

        if (!$reservationData) {
            throw new RuntimeException('Reservation data is empty or expired');
        }

        $reservation = json_decode($reservationData, true);

        if (!$reservation || !is_array($reservation)) {
            throw new RuntimeException('Invalid reservation data format');
        }

        if (!isset($reservation['student_id']) || !isset($reservation['course_id']) || !isset($reservation['group_id'])) {
            throw new RuntimeException('Reservation data is incomplete');
        }

        Redis::del($reservationKey);
        Redis::del('student_reservation:' . $reservation['student_id'] . ':' . $reservation['course_id']);

        $enrollment = $this->enrollmentRepository->create([
            'student_id' => $reservation['student_id'],
            'course_id' => $reservation['course_id'],
            'group_id' => $reservation['group_id'],
            'enrollment_date' => now(),
            'status' => 'active',
            'progress' => 0,
            'payment_id' => $paymentId,
        ]);

        $group = $this->groupRepository->findById($reservation['group_id']);

        if (!$group) {
            throw new RuntimeException('Group not found');
        }

        $group->increment('current_students');

        $this->invalidateEnrollmentCache($enrollment->_id);
        Cache::forget(config('cache.keys.group') . $reservation['group_id']);
        $this->cacheService->flushByTag(config('cache.tags.groups_list'));

        event(new EnrollmentCreated(
            $enrollment->student_id,
            $enrollment->course_id,
            $enrollment->group_id,
        ));

        return $enrollment;
    }

    private function invalidateEnrollmentCache(string $enrollmentId): void
    {
        Cache::forget(config('cache.keys.enrollment') . $enrollmentId);
        $this->cacheService->flushByTag(config('cache.tags.enrollments_list'));
    }
}
