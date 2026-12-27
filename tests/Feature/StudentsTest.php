<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Support\CurrentBranch;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;
use Tests\PersonTestCase;

class StudentsTest extends PersonTestCase
{
    public function test_a_new_student_gets_a_login_a_role_a_branch_and_a_profile(): void
    {
        $student = $this->addStudent(['email' => 'Sana@X.test', 'previous_school' => 'City School']);

        $this->assertSame('LHR-2026-0001', $student['admission_no']);
        $this->assertSame('Lahore Campus', $student['branch']['name']);
        $this->assertSame('0301 7654321', $student['profile']['phone']);

        $user = User::find($student['user_id']);
        $this->assertSame('sana@x.test', $user->email);
        $this->assertTrue(Hash::check($this->password()['password'], $user->password));
        $this->assertSame(['Student'], $user->portalRoles->pluck('name')->all());
        $this->assertSame(['Lahore Campus'], $user->branches->pluck('name')->all());
        $this->assertSame('Khan', $user->profile->father_name);
    }

    public function test_numbers_count_by_branch_and_year(): void
    {
        $number = fn (array $values) => $this->addStudent($values + ['email' => uniqid().'@x.test'])['admission_no'];

        $this->assertSame('LHR-2026-0001', $number([]));
        $this->assertSame('LHR-2026-0002', $number([]));
        $this->assertSame('MUX-2026-0001', $number(['branch_id' => $this->multan->id]));
        $this->assertSame('LHR-2025-0001', $number(['admission_date' => '2025-08-01']));
        $this->assertSame('LHR-2026-0041', $number(['admission_no' => 'LHR-2026-0041']));
        $this->assertSame('LHR-2026-OLD', $number(['admission_no' => 'LHR-2026-OLD']));
        $this->assertSame('LHR-2026-0042', $number([]));

        $this->postJson('/api/students', $this->studentForm(['admission_no' => 'LHR-2026-0041']))
            ->assertJsonValidationErrorFor('admission_no');
        $this->postJson('/api/students', $this->studentForm(['admission_no' => 'A B']))
            ->assertJsonValidationErrorFor('admission_no');
    }

    public function test_the_form_must_be_complete(): void
    {
        $this->postJson('/api/students', [])->assertJsonValidationErrors([
            'name', 'email', 'password', 'branch_id', 'admission_date', 'status',
            'profile.date_of_birth' => 'The date of birth field is required.',
            'profile.father_name',
        ])->assertJsonMissingValidationErrors(['admission_no', 'guardian_name', 'profile.phone']);

        $this->postJson('/api/students', $this->studentForm(['guardian_relation' => 'Uncle']))
            ->assertJsonValidationErrors(['guardian_name', 'guardian_phone']);
        $this->postJson('/api/students', $this->studentForm(['status' => 'on_leave']))
            ->assertJsonValidationErrorFor('status');
        $this->assertSame(0, Student::count());
    }

    public function test_an_email_belongs_to_one_person(): void
    {
        $this->addStudent();

        $this->postJson('/api/students', $this->studentForm())->assertJsonValidationErrorFor('email');
        $this->postJson('/api/teachers', $this->teacherForm(['email' => 'SANA@x.test']))->assertJsonValidationErrorFor('email');
    }

    public function test_editing_does_not_touch_the_login(): void
    {
        $student = $this->addStudent();
        $password = User::find($student['user_id'])->password;

        $this->putJson("/api/students/{$student['id']}", [
            'name' => 'Sana Khan',
            'email' => 'thief@x.test',
            'admission_no' => $student['admission_no'],
            'status' => 'graduated',
            'profile' => ['city' => 'Okara'] + self::PROFILE,
        ] + $this->studentForm($this->password('Other-pass-word-2')))
            ->assertOk()
            ->assertJsonPath('data.name', 'Sana Khan')
            ->assertJsonPath('data.status', 'graduated')
            ->assertJsonPath('data.profile.city', 'Okara');

        $user = User::find($student['user_id']);
        $this->assertSame('sana@x.test', $user->email);
        $this->assertSame($password, $user->password);
    }

    public function test_the_history_says_what_changed_but_no_personal_details(): void
    {
        $student = $this->addStudent();
        $form = ['admission_no' => $student['admission_no']];
        $this->putJson("/api/students/{$student['id']}", $this->studentForm($form + ['status' => 'left', 'profile' => ['city' => 'Okara'] + self::PROFILE]))->assertOk();
        // Nothing is different, so nothing is written down.
        $this->putJson("/api/students/{$student['id']}", $this->studentForm($form + ['status' => 'left', 'profile' => ['city' => 'Okara'] + self::PROFILE]))->assertOk();

        $entries = $this->getJson("/api/students/{$student['id']}/activities")->assertOk()->json('data');
        $this->assertSame(['updated', 'created'], array_column($entries, 'event'));
        $this->assertSame([['field' => 'status', 'old' => 'Active', 'new' => 'Left']], $entries[0]['changes']);
        $this->assertSame(['Profile details changed'], $entries[0]['notes']);
        $this->assertSame(['Lahore Campus'], $entries[0]['branches']);
        $this->assertStringNotContainsString('Okara', Activity::all()->toJson());
    }

    public function test_staff_work_only_with_the_students_of_their_branches(): void
    {
        $mine = $this->addStudent();
        $theirs = $this->addStudent(['email' => 'b@x.test', 'branch_id' => $this->multan->id]);
        $this->actingAs($this->staffOf($this->lahore, ['students.view', 'students.add', 'students.edit', 'students.delete']));

        $this->getJson('/api/students')->assertOk()->assertJsonPath('data.*.id', [$mine['id']]);
        $this->getJson("/api/students?branch_id={$this->multan->id}")->assertJsonCount(0, 'data');
        foreach (["/api/students/{$theirs['id']}", "/api/students/{$theirs['id']}/activities"] as $url) {
            $this->getJson($url)->assertNotFound();
        }
        $this->putJson("/api/students/{$theirs['id']}", $this->studentForm())->assertNotFound();
        $this->deleteJson("/api/students/{$theirs['id']}")->assertNotFound();

        // Neither a new student nor an old one goes into a branch that is not theirs.
        $elsewhere = ['branch_id' => $this->multan->id, 'admission_no' => $mine['admission_no']];
        $this->postJson('/api/students', $this->studentForm(['branch_id' => $this->multan->id, 'email' => 'c@x.test']))->assertJsonValidationErrorFor('branch_id');
        $this->putJson("/api/students/{$mine['id']}", $this->studentForm($elsewhere))->assertJsonValidationErrorFor('branch_id');
        $this->addStudent(['email' => 'c@x.test']);
    }

    public function test_moving_a_student_moves_the_login_too(): void
    {
        $student = $this->addStudent();
        // The old branch is open in the top bar, which must not lose the student on the way.
        $this->withHeader(CurrentBranch::HEADER, (string) $this->lahore->id)
            ->putJson("/api/students/{$student['id']}", $this->studentForm(['branch_id' => $this->multan->id, 'admission_no' => $student['admission_no']]))
            ->assertOk()
            ->assertJsonPath('data.branch.name', 'Multan Campus')
            ->assertJsonPath('data.admission_no', 'LHR-2026-0001');

        $this->assertSame(['Multan Campus'], User::find($student['user_id'])->branches->pluck('name')->all());
        $this->getJson('/api/students')->assertJsonCount(0, 'data');
        $this->withHeader(CurrentBranch::HEADER, '')->getJson('/api/students')->assertJsonCount(1, 'data');
    }

    public function test_a_paused_branch_gets_nobody_new(): void
    {
        $student = $this->addStudent();
        $this->lahore->update(['is_active' => false]);

        $this->postJson('/api/students', $this->studentForm(['email' => 'b@x.test']))->assertJsonValidationErrorFor('branch_id');
        $this->putJson("/api/students/{$student['id']}", $this->studentForm(['admission_no' => $student['admission_no']]))->assertOk();
    }

    public function test_the_users_page_cannot_take_a_student_out_of_the_branch(): void
    {
        $student = $this->addStudent();
        $form = ['name' => 'Sana', 'email' => 'sana@x.test'];
        $url = "/api/users/{$student['user_id']}";

        $this->putJson($url, $form + ['branches' => [$this->multan->id]])->assertJsonValidationErrors([
            'branches' => 'They are in Lahore Campus as a student. Move them on the Students page first.',
        ]);
        $this->putJson($url, $form + ['branches' => [$this->lahore->id, $this->multan->id]])->assertOk();
        $this->deleteJson($url)->assertJsonValidationErrors(['user' => 'This user is a student. Delete them on the Students page.']);
        $this->assertSame(1, Student::count());
    }

    public function test_deleting_a_student_deletes_the_login(): void
    {
        $student = $this->addStudent();

        $this->deleteJson("/api/students/{$student['id']}")->assertOk();

        $this->assertNull(User::find($student['user_id']));
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('profiles', 0);
    }

    public function test_a_login_with_another_role_stays(): void
    {
        $student = $this->addStudent();
        $user = User::find($student['user_id']);
        $user->portalRoles()->attach($this->administrator(), ['portal_id' => $this->home->id]);

        $this->deleteJson("/api/students/{$student['id']}")->assertOk();

        $this->assertSame(['Administrator'], $user->fresh()->portalRoles->pluck('name')->all());
    }

    public function test_search_and_status(): void
    {
        $this->addStudent();
        $this->addStudent(['name' => 'Bilal', 'email' => 'bilal@x.test', 'status' => 'left']);
        $names = fn (string $query) => $this->getJson("/api/students?{$query}")->assertOk()->json('data.*.name');

        $this->assertSame(['Bilal'], $names('search=bil'));
        $this->assertSame(['Bilal'], $names('search=BILAL@x.test'));
        $this->assertSame(['Bilal'], $names('search=2026-0002'));
        $this->assertSame(['Sana'], $names('status=active'));
        $this->getJson('/api/students?status=x')->assertJsonValidationErrorFor('status');
    }

    public function test_permissions_and_who_sees_personal_details(): void
    {
        $student = $this->addStudent();
        $url = "/api/students/{$student['id']}";

        $this->getJson('/api/students')->assertJsonMissingPath('data.0.profile');
        $this->actingAs($this->staffOf($this->lahore, ['students.view']));
        $this->getJson($url)->assertOk()->assertJsonMissingPath('data.profile')->assertJsonPath('data.can', ['update' => false, 'delete' => false]);
        $this->getJson('/api/branch-options')->assertOk();
        $this->postJson('/api/students', $this->studentForm())->assertForbidden();
        $this->putJson($url, [])->assertForbidden();
        $this->deleteJson($url)->assertForbidden();

        $this->actingAs($this->staffOf($this->lahore, ['teachers.view']));
        $this->getJson('/api/students')->assertForbidden();
        $this->getJson("{$url}/activities")->assertForbidden();
    }
}
