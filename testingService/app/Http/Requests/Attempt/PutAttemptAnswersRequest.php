<?php

namespace App\Http\Requests\Attempt;

use App\Http\Requests\ApiFormRequest;

class PutAttemptAnswersRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'answers' => ['required', 'array'],
            'answers.*.item_id' => ['required', 'string'],
            'answers.*.selected_option_ids' => ['nullable', 'array'],
            'answers.*.selected_option_ids.*' => ['string'],
            'answers.*.answer_text' => ['nullable', 'string'],
        ];
    }
}
