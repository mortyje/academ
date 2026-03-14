<?php

namespace App\DTOs;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'RegisterDTO',
    required: ['name', 'email', 'password'],
    properties: [
        new OA\Property(property: 'name', type: 'string', example: 'John Doe'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'john@example.com'),
        new OA\Property(property: 'password', type: 'string', format: 'password', example: 'secret123'),
    ]
)]
class RegisterDTO
{
    public string $name;
    public string $email;
    public string $password;

    public function __construct(array $validated)
    {
        $this->name = $validated['name'];
        $this->email = $validated['email'];
        $this->password = $validated['password'];
    }
}
