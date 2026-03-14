<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'sometimes|string|max:255',
            'type' => ['sometimes', Rule::in(['video', 'theory', 'test'])],
            'video_key' => 'required_if:type,video|nullable|string',
            'content' => 'required_if:type,theory|nullable|string',
            'test_id' => 'required_if:type,test|nullable|uuid',
        ];
    }
}
