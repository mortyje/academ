<?php

namespace App\DTOs\CourseEnrollment;

readonly class ReserveEnrollmentDTO
{
    public function __construct(
        public string $studentId,
        public string $courseId,
        public string $groupId,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            studentId: $data['student_id'],
            courseId: $data['course_id'],
            groupId: $data['group_id'],
        );
    }

    public function toArray(): array
    {
        return [
            'student_id' => $this->studentId,
            'course_id' => $this->courseId,
            'group_id' => $this->groupId,
        ];
    }
}
