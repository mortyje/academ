<?php

namespace App\Http\Requests\Course;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateCourseRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'subject' => 'sometimes|string|max:100',
            'exam_type' => 'sometimes|string|max:50',
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'duration_weeks' => 'sometimes|integer|min:1|max:104',
            'group_ids' => 'sometimes|array',
            'group_ids.*' => 'string',
            'modules' => 'sometimes|array',
            'modules.*.module_id' => 'nullable|array',
            'modules.*.title' => 'required_with:modules|string|max:255',
            'modules.*.order' => 'required_with:modules|integer|min:1',
            'modules.*.learning_items' => 'nullable|array',
        ];
    }

    public function messages(): array
    {
        return [
            'duration_weeks.min' => 'Длительность должна быть минимум 1 неделя',
            'duration_weeks.max' => 'Длительность не может превышать 104 недели',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'error' => 'Validation failed',
                'messages' => $validator->errors()
            ], 422)
        );
    }
}
