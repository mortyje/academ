<?php

namespace App\Http\Requests\Review;

use App\Http\Requests\ApiFormRequest;

class ReviewQueueRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return is_string(request()->attributes->get('user_id'))
            && in_array(request()->attributes->get('role'), ['teacher', 'admin'], true);
    }

    public function rules(): array
    {
        return [
            'group_id' => ['nullable', 'string'],
            'status' => ['nullable', 'in:pending,claimed,graded,active'],
            'cursor' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
