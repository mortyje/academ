<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEducationInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'education_info' => 'required|array',
            'education_info.groups' => 'nullable|array',
            'education_info.groups.*' => 'string|max:100',
            'education_info.exam_goals' => 'nullable|array',
            'education_info.exam_goals.*.id' => 'nullable|string',
            'education_info.exam_goals.*.name' => 'nullable|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'education_info.required' => 'Education info data is required',
            'education_info.groups.*.max' => 'Each group name must not exceed 100 characters',
            'education_info.exam_goals.*.name.max' => 'Each exam goal name must not exceed 100 characters',
        ];
    }
}
