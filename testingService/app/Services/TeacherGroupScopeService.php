<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TeacherGroupScopeService
{
    public function resolveGroupIds(string $teacherId, ?string $jwtToken): array
    {
        $normalizedTeacherId = $this->normalizeNullableString($teacherId);
        $normalizedJwtToken = $this->normalizeNullableString($jwtToken);

        if ($normalizedTeacherId === null || $normalizedJwtToken === null) {
            return [];
        }

        $cacheKey = 'teacher_group_scope:'.$normalizedTeacherId;
        $ttlSeconds = max((int) config('services.courses.group_scope_cache_ttl_sec', 30), 1);
        $cachedGroupIds = Cache::get($cacheKey);
        if (is_array($cachedGroupIds)) {
            return $cachedGroupIds;
        }

        $groupIds = $this->fetchGroupIdsFromCoursesService($normalizedJwtToken);
        if ($groupIds === null) {
            return [];
        }

        Cache::put($cacheKey, $groupIds, now()->addSeconds($ttlSeconds));

        return $groupIds;
    }

    public function teacherOwnsGroup(string $teacherId, ?string $jwtToken, ?string $groupId): bool
    {
        $normalizedGroupId = $this->normalizeNullableString($groupId);
        if ($normalizedGroupId === null) {
            return false;
        }

        return in_array($normalizedGroupId, $this->resolveGroupIds($teacherId, $jwtToken), true);
    }

    private function fetchGroupIdsFromCoursesService(string $jwtToken): ?array
    {
        $baseUrl = rtrim((string) config('services.courses.base_url', ''), '/');
        if ($baseUrl === '') {
            return null;
        }

        $groupsPerPage = max((int) config('services.courses.groups_per_page', 100), 1);
        $maxPages = max((int) config('services.courses.max_pages', 10), 1);
        $timeoutSeconds = max((int) config('services.courses.timeout_sec', 3), 1);
        $groupIds = [];

        for ($page = 1; $page <= $maxPages; $page++) {
            try {
                $response = Http::acceptJson()
                    ->withHeaders(['Cookie' => "jwt_token={$jwtToken}"])
                    ->timeout($timeoutSeconds)
                    ->get($baseUrl.'/groups', [
                        'per_page' => $groupsPerPage,
                        'page' => $page,
                    ]);
            } catch (Throwable $exception) {
                Log::warning('Failed to resolve teacher group scope from courses service', [
                    'message' => $exception->getMessage(),
                ]);

                return null;
            }

            if (!$response->successful()) {
                return null;
            }

            $payload = $response->json();
            $items = is_array($payload['data'] ?? null) ? $payload['data'] : [];

            foreach ($items as $item) {
                $groupId = $this->normalizeNullableString($item['id'] ?? null);
                if ($groupId === null) {
                    continue;
                }

                $groupIds[$groupId] = true;
            }

            if (!$this->hasNextPage($payload, $page)) {
                break;
            }
        }

        return array_keys($groupIds);
    }

    private function hasNextPage(array $payload, int $currentPage): bool
    {
        $meta = $payload['meta'] ?? null;
        if (!is_array($meta)) {
            return false;
        }

        $normalizedCurrentPage = (int) ($meta['current_page'] ?? $currentPage);
        $normalizedLastPage = (int) ($meta['last_page'] ?? $normalizedCurrentPage);

        return $normalizedCurrentPage < $normalizedLastPage;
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
