<?php

namespace App\Http\Requests\Group;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreGroupRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'course_id' => 'required|string',
            'name' => 'required|string|max:255',
            'start_date' => 'required|date|after:today',
            'end_date' => 'required|date|after:start_date',
            'max_students' => 'required|integer|min:1|max:100',
            'schedule' => 'nullable|array',
            'schedule.*.day' => 'required|string|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'schedule.*.time' => 'required|string|regex:/^([01]\d|2[0-3]):([0-5]\d)$/',
            'schedule.*.duration_minutes' => 'required|integer|min:30|max:240',
            'teacher_id' => 'nullable|string',
            'status' => 'nullable|string|in:planned,enrolling,active,completed,cancelled',
        ];
    }

    public function messages(): array
    {
        return [
            'course_id.required' => 'ID курса обязателен',
            'course_id.string' => 'ID курса должен быть строкой',

            'name.required' => 'Название группы обязательно',
            'name.string' => 'Название группы должно быть строкой',
            'name.max' => 'Название группы не должно превышать 255 символов',

            'start_date.required' => 'Дата начала обязательна',
            'start_date.date' => 'Дата начала должна быть корректной датой',
            'start_date.after' => 'Дата начала должна быть в будущем',

            'end_date.required' => 'Дата окончания обязательна',
            'end_date.date' => 'Дата окончания должна быть корректной датой',
            'end_date.after' => 'Дата окончания должна быть после даты начала',

            'max_students.required' => 'Максимальное количество студентов обязательно',
            'max_students.integer' => 'Максимальное количество студентов должно быть целым числом',
            'max_students.min' => 'Минимальное количество студентов — 1',
            'max_students.max' => 'Максимальное количество студентов — 100',

            'schedule.array' => 'Расписание должно быть массивом',

            'schedule.*.day.required' => 'День недели обязателен для каждого элемента расписания',
            'schedule.*.day.string' => 'День недели должен быть строкой',
            'schedule.*.day.in' => 'Допустимые дни: monday, tuesday, wednesday, thursday, friday, saturday, sunday',

            'schedule.*.time.required' => 'Время обязательно для каждого элемента расписания',
            'schedule.*.time.string' => 'Время должно быть строкой',
            'schedule.*.time.regex' => 'Время должно быть в формате HH:MM (например, 18:00)',

            'schedule.*.duration_minutes.required' => 'Длительность занятия обязательна',
            'schedule.*.duration_minutes.integer' => 'Длительность занятия должна быть целым числом',
            'schedule.*.duration_minutes.min' => 'Минимальная длительность занятия — 30 минут',
            'schedule.*.duration_minutes.max' => 'Максимальная длительность занятия — 240 минут (4 часа)',

            'teacher_id.string' => 'ID преподавателя должен быть строкой',

            'status.string' => 'Статус должен быть строкой',
            'status.in' => 'Допустимые статусы: planned, enrolling, active, completed, cancelled',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'error' => 'Validation failed',
                'messages' => $validator->errors()
            ], 422)
        );
    }
}
