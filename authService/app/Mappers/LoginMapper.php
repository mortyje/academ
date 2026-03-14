<?php

namespace App\Mappers;

use App\DTOs\LoginDTO;

class LoginMapper
{
    public static function dtoToArray(LoginDTO $dto): array
    {
        return [
            'email' => $dto->email,
            'password' => $dto->password
        ];
    }
}
