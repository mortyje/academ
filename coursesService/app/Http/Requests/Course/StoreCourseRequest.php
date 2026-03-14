<?php

namespace App\Http\Requests\Course;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreCourseRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'subject' => 'required|string|max:100',
            'exam_type' => 'required|string|max:50',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'duration_weeks' => 'required|integer|min:1|max:104',
            'group_ids' => 'nullable|array',
            'group_ids.*' => 'string',
            'modules' => 'nullable|array',
            'modules.*.module_id' => 'nullable|array',
            'modules.*.title' => 'required|string|max:255',
            'modules.*.order' => 'required|integer|min:1',
            'modules.*.learning_items' => 'nullable|array',
        ];
    }

    public function messages(): array
    {
        return [
            'subject.required' => 'Поле "предмет" обязательно для заполнения',
            'exam_type.required' => 'Поле "тип экзамена" обязательно для заполнения',
            'title.required' => 'Поле "название" обязательно для заполнения',
            'description.required' => 'Поле "описание" обязательно для заполнения',
            'duration_weeks.required' => 'Поле "длительность" обязательно для заполнения',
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
