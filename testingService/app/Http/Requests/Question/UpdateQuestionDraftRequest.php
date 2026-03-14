<?php

namespace App\Http\Requests\Question;

use App\Http\Requests\ApiFormRequest;

class UpdateQuestionDraftRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return is_string(request()->attributes->get('user_id'))
            && in_array(request()->attributes->get('role'), ['teacher', 'admin'], true);
    }

    public function rules(): array
    {
        return [
            'prompt' => ['sometimes', 'string'],
            'theme' => ['sometimes', 'string', 'max:120'],
            'tags' => ['sometimes', 'array', 'max:30'],
            'tags.*' => ['required_with:tags', 'string', 'max:64'],
            'options' => ['sometimes', 'array', 'min:2'],
            'options.*.text' => ['required_with:options', 'string'],
            'correct_indices' => ['sometimes', 'array', 'min:1'],
            'correct_indices.*' => ['required', 'integer', 'min:0'],
            'explanation' => ['sometimes', 'nullable', 'string'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $options = $this->input('options');
            $indices = $this->input('correct_indices', []);
            if ($options !== null) {
                foreach ($indices as $index) {
                    if (!isset($options[$index])) {
                        $validator->errors()->add('correct_indices', 'Correct index is out of options range.');
                    }
                }
            }
        });
    }
}
