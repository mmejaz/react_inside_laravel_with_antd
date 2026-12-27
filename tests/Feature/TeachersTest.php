<?php

namespace Tests\Feature;

use App\Models\Teacher;
use App\Models\User;
use Tests\PersonTestCase;

/** What is different for teachers. The rest is the same code as for students, see StudentsTest. */
class TeachersTest extends PersonTestCase
{
    public function test_adding_editing_and_deleting(): void
    {
        $teacher = $this->addTeacher(['specialization' => 'Physics']);
        $url = "/api/teachers/{$teacher['id']}";

        $this->assertSame('LHR-T-0001', $teacher['employee_no']);
        $this->assertSame('LHR-T-0002', $this->addTeacher(['email' => 'b@x.test', 'joining_date' => '2020-01-01'])['employee_no']);
        $this->assertSame(['Teacher'], User::find($teacher['user_id'])->portalRoles->pluck('name')->all());

        $this->putJson($url, $this->teacherForm(['employee_no' => 'LHR-T-0001', 'designation' => 'Professor', 'status' => 'on_leave']))
            ->assertOk()
            ->assertJsonPath('data.designation', 'Professor')
            ->assertJsonPath('data.specialization', 'Physics');
        $this->getJson("{$url}/activities")->assertOk()->assertJsonCount(2, 'data');

        $this->deleteJson($url)->assertOk();
        $this->assertSame(1, Teacher::count());
        $this->assertNull(User::find($teacher['user_id']));
    }

    public function test_the_form_must_be_complete(): void
    {
        $this->postJson('/api/teachers', [])->assertJsonValidationErrors(['joining_date', 'designation', 'qualification', 'branch_id', 'profile']);
        $this->postJson('/api/teachers', $this->teacherForm(['status' => 'graduated']))->assertJsonValidationErrorFor('status');
    }

    public function test_only_those_of_ones_own_branches_are_seen(): void
    {
        $mine = $this->addTeacher();
        $theirs = $this->addTeacher(['email' => 'b@x.test', 'branch_id' => $this->multan->id]);
        $this->actingAs($this->staffOf($this->lahore, ['teachers.view', 'teachers.edit']));

        $this->getJson('/api/teachers')->assertJsonPath('data.*.id', [$mine['id']]);
        $this->getJson("/api/teachers/{$theirs['id']}")->assertNotFound();
    }

    public function test_nobody_deletes_or_moves_their_own_record(): void
    {
        $teacher = $this->addTeacher();
        $user = User::find($teacher['user_id']);
        $user->branches()->attach($this->multan);
        $user->portalRoles->first()->givePermissionTo(['teachers.edit', 'teachers.delete']);
        // Another person signs in, with another password.
        $this->flushSession()->actingAs($user->fresh());

        $this->deleteJson("/api/teachers/{$teacher['id']}")->assertJsonValidationErrorFor('person');
        $this->putJson("/api/teachers/{$teacher['id']}", $this->teacherForm(['employee_no' => 'LHR-T-0001', 'branch_id' => $this->multan->id]))
            ->assertJsonValidationErrors(['branch_id' => 'You cannot change your own branch.']);
    }
}
