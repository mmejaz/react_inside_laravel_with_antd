<?php

namespace App\Http\Requests;

use App\Models\Teacher;

class TeacherRequest extends PersonRequest
{
    protected function person(): ?Teacher
    {
        return $this->route('teacher');
    }

    protected function personClass(): string
    {
        return Teacher::class;
    }

    public function rules(): array
    {
        return parent::rules() + [
            'joining_date' => ['required', 'date_format:Y-m-d', 'after:1950-01-01', 'before_or_equal:+1 year'],
            'designation' => ['required', 'string', 'max:100'],
            'qualification' => ['required', 'string', 'max:255'],
            'specialization' => ['nullable', 'string', 'max:255'],
        ];
    }
}
