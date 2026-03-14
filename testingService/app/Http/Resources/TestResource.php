<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $resource = $this->resource;
        $draftVersion = data_get($resource, 'currentDraftVersion');
        $publishedVersion = data_get($resource, 'currentPublishedVersion');
        $activeVersion = $draftVersion ?? $publishedVersion;
        $items = data_get($resource, 'items')
            ?? data_get($resource, 'current_items')
            ?? data_get($activeVersion, 'items');
        $version = data_get($resource, 'version');
        if ($version === null) {
            $versionFromPublishedRelation = data_get($publishedVersion, 'version');
            if ($versionFromPublishedRelation !== null) {
                $version = (int) $versionFromPublishedRelation;
            }

            $publishedVersionNumber = data_get($resource, 'published_version');
            if ($version === null) {
                $version = $publishedVersionNumber ? (int) $publishedVersionNumber : null;
            }
        }

        $questionsCount = data_get($resource, 'questions_count');
        if ($questionsCount === null && is_array($items)) {
            $questionsCount = count($items);
        }

        return [
            'test_id' => data_get($resource, 'test_id') ?? data_get($resource, 'id'),
            'draft_version_id' => data_get($resource, 'draft_version_id') ?? data_get($resource, 'current_draft_version_id'),
            'published_version_id' => data_get($resource, 'published_version_id') ?? data_get($resource, 'current_published_version_id'),
            'version' => $version,
            'max_score' => data_get($resource, 'max_score')
                ?? data_get($resource, 'current_max_score')
                ?? data_get($activeVersion, 'max_score'),
            'status' => data_get($resource, 'status'),
            'title' => data_get($resource, 'title')
                ?? data_get($resource, 'current_title')
                ?? data_get($activeVersion, 'title'),
            'description' => data_get($resource, 'description')
                ?? data_get($resource, 'current_description')
                ?? data_get($activeVersion, 'description'),
            'time_limit_sec' => data_get($resource, 'time_limit_sec')
                ?? data_get($resource, 'current_time_limit_sec')
                ?? data_get($activeVersion, 'time_limit_sec'),
            'items' => $items,
            'questions_count' => $questionsCount,
            'settings' => data_get($resource, 'settings')
                ?? data_get($resource, 'current_settings')
                ?? data_get($activeVersion, 'settings'),
            'themes' => data_get($resource, 'themes')
                ?? data_get($resource, 'current_themes')
                ?? data_get($activeVersion, 'themes')
                ?? [],
            'tags' => data_get($resource, 'tags')
                ?? data_get($resource, 'current_tags')
                ?? data_get($activeVersion, 'tags')
                ?? [],
        ];
    }
}
