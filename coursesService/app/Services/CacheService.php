<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;

readonly class CacheService
{
    public function __construct(
        private Request $request
    ) {}

    public function generateListKey(string $prefix, array $filters, int $perPage): string
    {
        $page = $this->request->input('page', 1);
        $page = max(1, (int) $page);

        ksort($filters);

        $filterHash = md5(http_build_query($filters));

        return "{$prefix}{$filterHash}:page:{$page}:per_page:{$perPage}";
    }

    public function rememberWithTag(string $tag, string $key, int $ttl, callable $callback): mixed
    {
        try {
            return Cache::tags([$tag])->remember($key, $ttl, $callback);
        } catch (Exception $e) {
            Log::error('Failed to cache with tag', [
                'tag' => $tag,
                'key' => $key,
                'error' => $e->getMessage()
            ]);

            return $callback();
        }
    }

    public function flushByTag(string $tag): void
    {
        try {
            Cache::tags([$tag])->flush();
        } catch (Exception $e) {
            Log::error('Failed to flush cache by tag', [
                'tag' => $tag,
                'error' => $e->getMessage()
            ]);
        }
    }
}
