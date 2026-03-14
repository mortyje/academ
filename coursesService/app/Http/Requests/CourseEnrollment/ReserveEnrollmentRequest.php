<?php

namespace App\Http\Requests\CourseEnrollment;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ReserveEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        $authenticatedUserId = $this->attributes->get('user_id');

        $this->merge([
            'student_id' => $authenticatedUserId,
        ]);
    }

    public function rules(): array
    {
        return [
            'student_id' => 'required|string',
            'course_id' => 'required|string',
            'group_id' => 'required|string',
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'ID студента обязателен',
            'course_id.required' => 'ID курса обязателен',
            'group_id.required' => 'ID группы обязателен',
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
