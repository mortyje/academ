<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

class UserDeletionInitiated
{
    use Dispatchable;

    public function __construct(
        public string $userId
    ){}
}
