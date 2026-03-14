<?php

namespace App\DTOs\Group;

use Carbon\Carbon;

readonly class CreateGroupDTO
{
    public function __construct(
        public string $courseId,
        public string $name,
        public Carbon $startDate,
        public Carbon $endDate,
        public int $maxStudents,
        public array $schedule,
        public ?string $teacherId,
        public string $status,
        public int $currentStudents,
    ){}

    public static function fromRequest(array $data): self
    {
        return new self(
            courseId: $data['course_id'],
            name: $data['name'],
            startDate: Carbon::parse($data['start_date']),
            endDate: Carbon::parse($data['end_date']),
            maxStudents: $data['max_students'],
            schedule: $data['schedule'] ?? [],
            teacherId: $data['teacher_id'] ?? null,
            status: $data['status'] ?? 'planned',
            currentStudents: 0,
        );
    }

    public function toArray(): array
    {
        return [
            'course_id' => $this->courseId,
            'name' => $this->name,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'max_students' => $this->maxStudents,
            'schedule' => $this->schedule,
            'teacher_id' => $this->teacherId,
            'status' => $this->status,
            'current_students' => $this->currentStudents,
        ];
    }
}
