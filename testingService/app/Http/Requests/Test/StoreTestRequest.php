<?php

namespace App\Http\Requests\Test;

use App\Http\Requests\ApiFormRequest;

class StoreTestRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return is_string(request()->attributes->get('user_id'))
            && in_array(request()->attributes->get('role'), ['teacher', 'admin'], true);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string'],
            'description' => ['nullable', 'string'],
            'time_limit_sec' => ['nullable', 'integer', 'min:1'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.question_id' => ['required', 'string'],
            'items.*.weight' => ['required', 'numeric', 'min:0'],
            'items.*.order' => ['required', 'integer', 'min:0'],
            'settings' => ['required', 'array'],
            'settings.shuffle_questions' => ['required', 'boolean'],
            'settings.shuffle_options' => ['required', 'boolean'],
            'settings.scoring_policy' => ['required', 'string'],
            'tags' => ['sometimes', 'array', 'max:30'],
            'tags.*' => ['required_with:tags', 'string', 'max:64'],
        ];
    }
}
