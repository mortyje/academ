<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $resource = $this->resource;
        $draftRevision = data_get($resource, 'currentDraftRevision');
        $publishedRevision = data_get($resource, 'currentPublishedRevision');
        $activeRevision = $draftRevision ?? $publishedRevision;
        $revision = data_get($resource, 'revision');
        if ($revision === null) {
            $versionFromPublishedRelation = data_get($publishedRevision, 'revision');
            if ($versionFromPublishedRelation !== null) {
                $revision = (int) $versionFromPublishedRelation;
            }

            $publishedRevisionNumber = data_get($resource, 'published_revision');
            if ($revision === null) {
                $revision = $publishedRevisionNumber ? (int) $publishedRevisionNumber : null;
            }
        }

        return [
            'question_id' => data_get($resource, 'question_id') ?? data_get($resource, 'id'),
            'draft_revision_id' => data_get($resource, 'draft_revision_id') ?? data_get($resource, 'current_draft_revision_id'),
            'published_revision_id' => data_get($resource, 'published_revision_id') ?? data_get($resource, 'current_published_revision_id'),
            'revision' => $revision,
            'status' => data_get($resource, 'status'),
            'prompt' => data_get($resource, 'prompt')
                ?? data_get($resource, 'current_prompt')
                ?? data_get($activeRevision, 'prompt'),
            'type' => data_get($resource, 'type')
                ?? data_get($resource, 'current_type')
                ?? data_get($activeRevision, 'type'),
            'theme' => data_get($resource, 'theme')
                ?? data_get($resource, 'current_theme')
                ?? data_get($activeRevision, 'theme')
                ?? 'general',
            'tags' => data_get($resource, 'tags')
                ?? data_get($resource, 'current_tags')
                ?? data_get($activeRevision, 'tags')
                ?? [],
            'options' => data_get($resource, 'options')
                ?? data_get($resource, 'current_options')
                ?? data_get($activeRevision, 'options'),
            'correct_indices' => data_get($resource, 'correct_indices')
                ?? data_get($resource, 'current_correct_indices')
                ?? data_get($activeRevision, 'correct_indices'),
            'explanation' => data_get($resource, 'explanation')
                ?? data_get($resource, 'current_explanation')
                ?? data_get($activeRevision, 'explanation'),
        ];
    }
}
