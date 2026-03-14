<?php

namespace App\Http\Requests\Test;

use App\Http\Requests\ApiFormRequest;

class UpdateTestDraftRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return is_string(request()->attributes->get('user_id'))
            && in_array(request()->attributes->get('role'), ['teacher', 'admin'], true);
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string'],
            'description' => ['sometimes', 'nullable', 'string'],
            'time_limit_sec' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.question_id' => ['required_with:items', 'string'],
            'items.*.weight' => ['required_with:items', 'numeric', 'min:0'],
            'items.*.order' => ['required_with:items', 'integer', 'min:0'],
            'settings' => ['sometimes', 'array'],
            'settings.shuffle_questions' => ['required_with:settings', 'boolean'],
            'settings.shuffle_options' => ['required_with:settings', 'boolean'],
            'settings.scoring_policy' => ['required_with:settings', 'string'],
            'tags' => ['sometimes', 'array', 'max:30'],
            'tags.*' => ['required_with:tags', 'string', 'max:64'],
        ];
    }
}
