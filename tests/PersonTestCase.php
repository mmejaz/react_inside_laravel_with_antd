<?php

namespace Tests;

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\StudentPortalSeeder;

/** For the tests of students and teachers: two branches, and the forms of both. */
abstract class PersonTestCase extends ModuleTestCase
{
    protected const PROFILE = [
        'date_of_birth' => '2008-05-17',
        'gender' => 'female',
        'phone' => '0301 7654321',
        'father_name' => 'Khan',
        'father_phone' => '0300 1234567',
        'country' => 'Pakistan',
        'state' => 'Punjab',
        'city' => 'Lahore',
        'postal_code' => '54000',
    ];

    protected Branch $lahore;

    protected Branch $multan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StudentPortalSeeder::class);
        $this->lahore = Branch::create(['name' => 'Lahore Campus', 'code' => 'LHR', 'city' => 'Lahore']);
        $this->multan = Branch::create(['name' => 'Multan Campus', 'code' => 'MUX', 'city' => 'Multan']);
        $this->actingAs($this->superAdmin());
    }

    /** @param  array<int, string>  $permissions */
    protected function staffOf(Branch $branch, array $permissions): User
    {
        $user = $this->userWhoCan(...$permissions);
        $user->branches()->attach($branch);

        return $user->fresh();
    }

    protected function studentForm(array $values = []): array
    {
        return $values + [
            'name' => 'Sana',
            'email' => 'sana@x.test',
            'branch_id' => $this->lahore->id,
            'admission_date' => '2026-08-01',
            'status' => 'active',
            'profile' => self::PROFILE,
        ] + $this->password();
    }

    protected function teacherForm(array $values = []): array
    {
        return $values + [
            'name' => 'Tariq',
            'email' => 'tariq@x.test',
            'branch_id' => $this->lahore->id,
            'joining_date' => '2025-03-01',
            'status' => 'active',
            'designation' => 'Lecturer',
            'qualification' => 'MSc Physics',
            'profile' => self::PROFILE,
        ] + $this->password();
    }

    protected function addStudent(array $values = []): array
    {
        return $this->postJson('/api/students', $this->studentForm($values))->assertCreated()->json('data');
    }

    protected function addTeacher(array $values = []): array
    {
        return $this->postJson('/api/teachers', $this->teacherForm($values))->assertCreated()->json('data');
    }
}
