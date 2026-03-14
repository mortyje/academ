<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePersonalInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'personal_info' => 'required|array',
            'personal_info.display_name' => 'nullable|string|max:100',
            'personal_info.avatar_url' => 'nullable|url',
            'personal_info.bio' => 'nullable|string|max:500',
            'personal_info.city' => 'nullable|string|max:100',
            'personal_info.telegram' => 'nullable|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'personal_info.required' => 'Personal info data is required',
            'personal_info.display_name.max.max' => 'Display name must not exceed 100 characters',
            'personal_info.avatar_url.url' => 'Invalid avatar URL format',
            'personal_info.bio.max' => 'Bio must not exceed 500 characters',
            'personal_info.city.max' => 'City must not exceed 100 characters',
            'personal_info.telegram.max' => 'Telegram must not exceed 100 characters',
        ];
    }
}
