<?php

namespace Database\Seeders;

use App\Casts\EncryptedEmail;
use App\Models\Branch;
use App\Models\User;
use App\Services\StudentService;
use App\Services\TeacherService;
use Illuminate\Database\Seeder;

/**
 * Two students and two teachers for local development only, one of each in both
 * branches. They log in with the password of DevUserSeeder. Safe to run again:
 * it never changes one that exists.
 */
class DevPeopleSeeder extends Seeder
{
    public const STUDENTS = [
        [
            'name' => 'Ayesha Khan',
            'email' => 'student1@lucy.test',
            'branch' => 'LHR',
            'admission_date' => '2026-08-03',
            'previous_school' => 'City School Lahore',
            'profile' => ['date_of_birth' => '2009-05-17', 'gender' => 'female', 'phone' => '0300 0000001', 'father_name' => 'Imran Khan', 'father_phone' => '0300 0000002', 'city' => 'Lahore', 'postal_code' => '54000'],
        ],
        [
            'name' => 'Bilal Ahmed',
            'email' => 'student2@lucy.test',
            'branch' => 'MUX',
            'admission_date' => '2026-08-05',
            'previous_school' => 'Public School Multan',
            'guardian_name' => 'Naveed Ahmed',
            'guardian_relation' => 'Uncle',
            'guardian_phone' => '0300 0000003',
            'profile' => ['date_of_birth' => '2008-11-02', 'gender' => 'male', 'phone' => '0300 0000004', 'father_name' => 'Rashid Ahmed', 'father_phone' => '0300 0000005', 'city' => 'Multan', 'postal_code' => '60000'],
        ],
    ];

    public const TEACHERS = [
        [
            'name' => 'Sana Iqbal',
            'email' => 'teacher1@lucy.test',
            'branch' => 'LHR',
            'joining_date' => '2023-03-01',
            'designation' => 'Lecturer',
            'qualification' => 'MSc Physics',
            'specialization' => 'Physics',
            'profile' => ['date_of_birth' => '1992-02-10', 'gender' => 'female', 'phone' => '0300 0000006', 'father_name' => 'Iqbal Hussain', 'father_phone' => '0300 0000007', 'city' => 'Lahore', 'postal_code' => '54000'],
        ],
        [
            'name' => 'Usman Ali',
            'email' => 'teacher2@lucy.test',
            'branch' => 'MUX',
            'joining_date' => '2021-09-15',
            'designation' => 'Assistant Professor',
            'qualification' => 'MPhil Mathematics',
            'specialization' => 'Mathematics',
            'profile' => ['date_of_birth' => '1987-07-24', 'gender' => 'male', 'phone' => '0300 0000008', 'father_name' => 'Ali Raza', 'father_phone' => '0300 0000009', 'city' => 'Multan', 'postal_code' => '60000'],
        ],
    ];

    public function run(StudentService $students, TeacherService $teachers): void
    {
        if (! app()->environment('local')) {
            $this->command?->error('DevPeopleSeeder only runs when APP_ENV=local.');

            return;
        }

        // Through the services, so each gets a login, role, branch, profile and number as in the app.
        $this->missing(self::STUDENTS, fn (array $data) => $students->create($data));
        $this->missing(self::TEACHERS, fn (array $data) => $teachers->create($data));
    }

    private function missing(array $people, callable $create): void
    {
        foreach ($people as $person) {
            if (User::where('email_hash', EncryptedEmail::hash($person['email']))->exists()) {
                continue;
            }

            $branch = Branch::firstWhere('code', $person['branch']);

            if (! $branch) {
                $this->command?->warn("{$person['name']} was not added: there is no branch {$person['branch']}.");

                continue;
            }

            $create([
                ...$person,
                'branch_id' => $branch->id,
                'status' => 'active',
                'password' => DevUserSeeder::PASSWORD,
                'profile' => ['country' => 'Pakistan', 'state' => 'Punjab', ...$person['profile']],
            ]);
        }
    }
}
