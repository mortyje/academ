<?php

namespace App\DTOs;

class ProfileDTO
{
    public function __construct(
        public string $userId,
        public array $personalInfo = [],
        public array $educationInfo = [],
        public array $settings = [],
        public array $cachedStats = []
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            userId: $data['user_id'] ?? '',
            personalInfo: $data['personal_info'] ?? [],
            educationInfo: $data['education_info'] ?? [],
            settings: $data['settings'] ?? [],
            cachedStats: $data['cached_stats'] ?? []
        );
    }

    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'personal_info' => $this->personalInfo,
            'education_info' => $this->educationInfo,
            'settings' => $this->settings,
            'cached_stats' => $this->cachedStats
        ];
    }
}
