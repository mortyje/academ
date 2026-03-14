<?php

namespace App\DTOs;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "LoginDTO",
    required: ["email", "password"],
    properties: [
        new OA\Property(property: "email", type: "string", format: "email", example: "user@example.com"),
        new OA\Property(property: "password", type: "string", format: "password", example: "yourpassword")
    ]
)]
class LoginDTO
{
    public string $email;
    public string $password;

    public function __construct(array $validated)
    {
        $this->email = $validated['email'];
        $this->password = $validated['password'];
    }
}
