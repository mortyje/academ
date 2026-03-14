<?php

namespace App\Services;

use Illuminate\Http\Exceptions\HttpResponseException;

class ApiErrorService
{
    public static function throw(string $error, int $status, array $messages = []): never
    {
        throw new HttpResponseException(response()->json([
            'error' => $error,
            'messages' => (object) $messages,
        ], $status));
    }
}
