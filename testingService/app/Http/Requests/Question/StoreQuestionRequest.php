<?php

namespace App\Http\Requests\Question;

use App\Http\Requests\ApiFormRequest;

class StoreQuestionRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return is_string(request()->attributes->get('user_id'))
            && in_array(request()->attributes->get('role'), ['teacher', 'admin'], true);
    }

    public function rules(): array
    {
        return [
            'prompt' => ['required', 'string'],
            'type' => ['required', 'in:single_choice,multi_choice,essay'],
            'theme' => ['sometimes', 'string', 'max:120'],
            'tags' => ['sometimes', 'array', 'max:30'],
            'tags.*' => ['required_with:tags', 'string', 'max:64'],
            'options' => ['exclude_if:type,essay', 'required', 'array', 'min:2'],
            'options.*.text' => ['required', 'string'],
            'correct_indices' => ['exclude_if:type,essay', 'required', 'array', 'min:1'],
            'correct_indices.*' => ['required', 'integer', 'min:0'],
            'explanation' => ['nullable', 'string'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($this->input('type') === 'essay') {
                return;
            }

            $options = $this->input('options', []);
            foreach ($this->input('correct_indices', []) as $index) {
                if (!isset($options[$index])) {
                    $validator->errors()->add('correct_indices', 'Correct index is out of options range.');
                }
            }
        });
    }
}
