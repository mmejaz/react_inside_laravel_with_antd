<?php

namespace App\Http\Requests;

use App\Models\Student;

class StudentRequest extends PersonRequest
{
    protected function person(): ?Student
    {
        return $this->route('student');
    }

    protected function personClass(): string
    {
        return Student::class;
    }

    public function rules(): array
    {
        // The father is in the profile. Someone else needs at least a name and a number.
        $guardian = 'required_with:guardian_name,guardian_relation,guardian_phone';

        return parent::rules() + [
            'admission_date' => ['required', 'date_format:Y-m-d', 'after:1950-01-01', 'before_or_equal:+1 year'],
            'previous_school' => ['nullable', 'string', 'max:255'],
            'guardian_name' => ['nullable', $guardian, 'string', 'max:255'],
            'guardian_relation' => ['nullable', 'string', 'max:50'],
            'guardian_phone' => ['nullable', $guardian, 'string', 'regex:/^[0-9+() -]{7,20}$/'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'guardian_name.required_with' => 'Enter the guardian\'s name.',
            'guardian_phone.required_with' => 'Enter the guardian\'s phone number.',
            'guardian_phone.regex' => 'Enter a phone number, such as 0300 1234567.',
        ];
    }
}
