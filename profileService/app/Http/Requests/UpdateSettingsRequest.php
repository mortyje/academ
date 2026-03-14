<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'settings' => 'required|array',
            'settings.timezone' => 'nullable|timezone',
            'settings.notifications' => 'nullable|array',
            'settings.notifications.email_enabled' => 'nullable|boolean',
            'settings.notifications.push_enabled' => 'nullable|boolean',
            'settings.notifications.digest_frequency' => 'nullable|in:instant,daily,weekly,never',
            'settings.notifications.channels' => 'nullable|array',
            'settings.notifications.channels.assignment_deadline' => 'nullable|boolean',
            'settings.notifications.channels.test_available' => 'nullable|boolean',
            'settings.notifications.channels.grade_posted' => 'nullable|boolean',
            'settings.notifications.channels.system_announcement' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'settings.required' => 'Settings data is required',
            'settings.timezone.timezone' => 'Invalid timezone provided',
            'settings.notifications.digest_frequency.in' => 'Invalid digest frequency',
        ];
    }
}
