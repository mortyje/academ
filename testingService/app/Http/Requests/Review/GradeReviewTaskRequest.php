<?php

namespace App\Http\Requests\Review;

use App\Http\Requests\ApiFormRequest;

class GradeReviewTaskRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return is_string(request()->attributes->get('user_id'))
            && in_array(request()->attributes->get('role'), ['teacher', 'admin'], true);
    }

    public function rules(): array
    {
        return [
            'score_awarded' => ['required', 'numeric', 'min:0'],
            'comment' => ['nullable', 'string'],
        ];
    }
}
