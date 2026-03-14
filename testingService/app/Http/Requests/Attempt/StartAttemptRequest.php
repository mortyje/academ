<?php

namespace App\Http\Requests\Attempt;

use App\Http\Requests\ApiFormRequest;

class StartAttemptRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return is_string(request()->attributes->get('user_id'))
            && request()->attributes->get('role') === 'student';
    }

    public function rules(): array
    {
        return [
            'user_id' => ['prohibited'],
            'lesson_id' => ['nullable', 'string'],
            'group_id' => ['nullable', 'string'],
            'test_id' => ['required', 'string'],
        ];
    }
}
