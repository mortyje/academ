<?php

namespace App\Models;

class BlockedGroup extends BaseModel
{
    protected $table = 'blocked_groups';

    protected $primaryKey = 'group_id';

    public $timestamps = false;

    protected $fillable = [
        'group_id',
        'blocked_at',
    ];

    protected $casts = [
        'blocked_at' => 'datetime',
    ];
}
