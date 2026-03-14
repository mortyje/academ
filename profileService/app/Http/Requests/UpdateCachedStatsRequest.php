<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCachedStatsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cached_stats' => 'required|array',
            'cached_stats.total_courses_enrolled' => 'nullable|integer|min:0',
            'cached_stats.total_courses_completed' => 'nullable|integer|min:0',
            'cached_stats.total_learning_hours' => 'nullable|numeric|min:0',
            'cached_stats.average_grade' => 'nullable|numeric|min:0|max:100',
            'cached_stats.points_balance' => 'nullable|integer|min:0',
            'cached_stats.achievements_count' => 'nullable|integer|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'cached_stats.required' => 'Cached stats data is required',
            'cached_stats.total_courses_enrolled.integer' => 'Courses enrolled must be an integer',
            'cached_stats.total_learning_hours.numeric' => 'Learning hours must be a number',
            'cached_stats.average_grade.max' => 'Average grade must not exceed 100',
        ];
    }
}
