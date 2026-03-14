<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Question extends BaseModel
{
    protected $table = 'questions';

    protected $fillable = [
        'author_id',
        'status',
        'current_draft_revision_id',
        'current_published_revision_id',
        'published_revision',
    ];

    public function currentDraftRevision(): BelongsTo
    {
        return $this->belongsTo(QuestionRevision::class, 'current_draft_revision_id');
    }

    public function currentPublishedRevision(): BelongsTo
    {
        return $this->belongsTo(QuestionRevision::class, 'current_published_revision_id');
    }
}
