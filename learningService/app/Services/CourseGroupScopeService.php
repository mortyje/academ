<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

readonly class CourseGroupScopeService
{
    public function resolveGroupContext(string $groupId, ?string $jwtToken, string $viewerRole): ?array
    {
        $normalizedGroupId = $this->normalizeNullableString($groupId);
        $normalizedJwtToken = $this->normalizeNullableString($jwtToken);
        if ($normalizedGroupId === null || $normalizedJwtToken === null) {
            return null;
        }

        if ($viewerRole === 'student') {
            return $this->resolveForStudent($normalizedGroupId, $normalizedJwtToken);
        }

        return $this->resolveForTeacherOrAdmin($normalizedGroupId, $normalizedJwtToken);
    }

    private function resolveForTeacherOrAdmin(string $groupId, string $jwtToken): ?array
    {
        $baseUrl = rtrim((string) config('services.courses.base_url', ''), '/');
        if ($baseUrl === '') {
            return null;
        }

        $timeoutSeconds = max((int) config('services.courses.timeout_sec', 3), 1);

        try {
            $response = Http::acceptJson()
                ->withHeaders(['Cookie' => "jwt_token={$jwtToken}"])
                ->timeout($timeoutSeconds)
                ->get($baseUrl.'/groups/'.$groupId);
        } catch (Throwable) {
            return null;
        }

        if (!$response->successful()) {
            return null;
        }

        $payload = $response->json();
        if (!is_array($payload)) {
            return null;
        }

        $group = $payload['data'] ?? null;
        if (!is_array($group)) {
            return null;
        }

        $resolvedGroupId = $this->normalizeNullableString($group['id'] ?? null);
        $courseId = $this->normalizeNullableString($group['course_id'] ?? null);

        if ($resolvedGroupId === null || $courseId === null) {
            return null;
        }

        return [
            'group_id' => $resolvedGroupId,
            'course_id' => $courseId,
        ];
    }

    private function resolveForStudent(string $groupId, string $jwtToken): ?array
    {
        $baseUrl = rtrim((string) config('services.courses.base_url', ''), '/');
        if ($baseUrl === '') {
            return null;
        }

        $timeoutSeconds = max((int) config('services.courses.timeout_sec', 3), 1);

        try {
            $response = Http::acceptJson()
                ->withHeaders(['Cookie' => "jwt_token={$jwtToken}"])
                ->timeout($timeoutSeconds)
                ->get($baseUrl.'/enrollments', [
                    'group_id' => $groupId,
                    'per_page' => 1,
                ]);
        } catch (Throwable) {
            return null;
        }

        if (!$response->successful()) {
            return null;
        }

        $payload = $response->json();
        if (!is_array($payload)) {
            return null;
        }

        $items = $payload['data'] ?? null;
        if (!is_array($items) || $items === []) {
            return null;
        }

        $firstEnrollment = $items[0];
        if (!is_array($firstEnrollment)) {
            return null;
        }

        $resolvedGroupId = $this->normalizeNullableString($firstEnrollment['group_id'] ?? null);
        $courseId = $this->normalizeNullableString($firstEnrollment['course_id'] ?? null);
        if ($resolvedGroupId === null || $courseId === null) {
            return null;
        }

        return [
            'group_id' => $resolvedGroupId,
            'course_id' => $courseId,
        ];
    }

    private function normalizeNullableString($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $normalized = trim($value);

        return $normalized !== '' ? $normalized : null;
    }
}

