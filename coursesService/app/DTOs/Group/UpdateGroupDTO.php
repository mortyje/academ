<?php

namespace App\DTOs\Group;

use Carbon\Carbon;

readonly class UpdateGroupDTO
{
    public function __construct(
        public ?string $name = null,
        public ?Carbon $startDate = null,
        public ?Carbon $endDate = null,
        public ?int $maxStudents = null,
        public ?array $schedule = null,
        public ?string $teacherId = null,
        public ?string $status = null,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            name: $data['name'] ?? null,
            startDate: isset($data['start_date']) ? Carbon::parse($data['start_date']) : null,
            endDate: isset($data['end_date']) ? Carbon::parse($data['end_date']) : null,
            maxStudents: $data['max_students'] ?? null,
            schedule: $data['schedule'] ?? null,
            teacherId: $data['teacher_id'] ?? null,
            status: $data['status'] ?? null,
        );
    }

    public function toArray(): array
    {
        $data = [];

        if ($this->name !== null) {
            $data['name'] = $this->name;
        }

        if ($this->startDate !== null) {
            $data['start_date'] = $this->startDate;
        }

        if ($this->endDate !== null) {
            $data['end_date'] = $this->endDate;
        }

        if ($this->maxStudents !== null) {
            $data['max_students'] = $this->maxStudents;
        }

        if ($this->schedule !== null) {
            $data['schedule'] = $this->schedule;
        }

        if ($this->teacherId !== null) {
            $data['teacher_id'] = $this->teacherId;
        }

        if ($this->status !== null) {
            $data['status'] = $this->status;
        }

        return $data;
    }
}
