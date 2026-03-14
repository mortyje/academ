<?php

namespace App\Http\Requests\CourseEnrollment;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => 'sometimes|string|in:active,completed,cancelled',
            'progress' => 'sometimes|integer|min:0|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'Допустимые статусы: active, completed, cancelled',
            'progress.min' => 'Прогресс не может быть меньше 0',
            'progress.max' => 'Прогресс не может быть больше 100',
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
