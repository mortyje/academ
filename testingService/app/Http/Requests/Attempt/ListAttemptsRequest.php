<?php

namespace App\Http\Requests\Attempt;

use App\Http\Requests\ApiFormRequest;

class ListAttemptsRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return is_string(request()->attributes->get('user_id'))
            && is_string(request()->attributes->get('role'));
    }

    public function rules(): array
    {
        return [
            'user_id' => ['prohibited'],
            'group_id' => ['nullable', 'string'],
            'status' => ['nullable', 'string'],
            'cursor' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
