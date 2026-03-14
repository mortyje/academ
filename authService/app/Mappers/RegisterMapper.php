<?php

namespace App\Mappers;

use App\DTOs\RegisterDTO;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RegisterMapper
{
    public static function dtoToEntity(RegisterDTO $dto): User
    {
        $user = new User();
        $user->name = $dto->name;
        $user->email = $dto->email;
        $user->password = Hash::make($dto->password);
        return $user;
    }
}
