<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateLessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'type' => ['required', Rule::in(['video', 'theory', 'test'])],
            'video_key' => 'required_if:type,video|nullable|string',
            'content' => 'required_if:type,theory|nullable|string',
            'test_id' => 'required_if:type,test|nullable|uuid',
        ];
    }
}
