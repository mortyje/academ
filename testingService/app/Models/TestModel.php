<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TestModel extends BaseModel
{
    protected $table = 'tests';

    protected $fillable = [
        'author_id',
        'status',
        'current_draft_version_id',
        'current_published_version_id',
        'published_version',
    ];

    public function currentDraftVersion(): BelongsTo
    {
        return $this->belongsTo(TestVersion::class, 'current_draft_version_id');
    }

    public function currentPublishedVersion(): BelongsTo
    {
        return $this->belongsTo(TestVersion::class, 'current_published_version_id');
    }
}
