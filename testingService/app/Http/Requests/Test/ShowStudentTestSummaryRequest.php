<?php

declare(strict_types=1);

namespace App\Http\Requests\Test;

use App\Http\Requests\ApiFormRequest;

class ShowStudentTestSummaryRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return is_string(request()->attributes->get('user_id'))
            && request()->attributes->get('role') === 'student';
    }

    public function rules(): array
    {
        return [
            'lesson_id' => ['required', 'string'],
            'group_id' => ['nullable', 'string'],
        ];
    }
}
