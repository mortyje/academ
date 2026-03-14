<?php

namespace App\Models;

class DeletedUser extends BaseModel
{
    protected $table = 'deleted_users';

    protected $primaryKey = 'user_id';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'deleted_at',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
    ];
}
