<?php

namespace App\Http\Requests\Question;

use App\Http\Requests\ApiFormRequest;

class ListQuestionsRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return is_string(request()->attributes->get('user_id'));
    }

    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'string', 'max:255'],
            'theme' => ['sometimes', 'string', 'max:120'],
            'tags' => ['sometimes', 'array', 'max:30'],
            'tags.*' => ['required_with:tags', 'string', 'max:64'],
        ];
    }
}
