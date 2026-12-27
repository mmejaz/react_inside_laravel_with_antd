<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Student;
use Illuminate\Support\Carbon;

class StudentService extends PersonService
{
    public function create(array $data): Student
    {
        return $this->add($data);
    }

    public function update(Student $student, array $data): Student
    {
        return $this->change($student, $data);
    }

    public function delete(Student $student): void
    {
        $this->remove($student);
    }

    protected function newPerson(): Student
    {
        return new Student;
    }

    /** Starts again every year. */
    protected function numberPrefix(Branch $branch, array $data): string
    {
        return "{$branch->code}-".Carbon::parse($data['admission_date'])->year.'-';
    }
}
