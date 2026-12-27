<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Teacher;

class TeacherService extends PersonService
{
    public function create(array $data): Teacher
    {
        return $this->add($data);
    }

    public function update(Teacher $teacher, array $data): Teacher
    {
        return $this->change($teacher, $data);
    }

    public function delete(Teacher $teacher): void
    {
        $this->remove($teacher);
    }

    protected function newPerson(): Teacher
    {
        return new Teacher;
    }

    protected function numberPrefix(Branch $branch, array $data): string
    {
        return "{$branch->code}-T-";
    }
}
