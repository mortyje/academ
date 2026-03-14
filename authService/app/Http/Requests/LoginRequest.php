<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "LoginRequest",
    required: ["email", "password"],
    properties: [
        new OA\Property(
            property: "email",
            description: "User email address",
            type: "string",
            format: "email",
            example: "user@example.com"
        ),
        new OA\Property(
            property: "password",
            description: "User password",
            type: "string",
            format: "password",
            example: "supersecret"
        )
    ]
)]
class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'email' => 'required|email',
            'password' => 'required|string'
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Поле email обязательно к заполнению',
            'email.email' => 'Поле email не соответствует формату электронной почты',
            'password.required' => 'Поле password обязательно к заполнению',
            'password.string' => 'Поле password не соответствует формату',
        ];
    }
}
