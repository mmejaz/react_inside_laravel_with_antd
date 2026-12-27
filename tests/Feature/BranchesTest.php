<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Tests\ModuleTestCase;

class BranchesTest extends ModuleTestCase
{
    private const FORM = ['name' => 'Karachi Campus', 'code' => 'khi', 'city' => 'Karachi'];

    private Branch $lahore;

    private Branch $multan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lahore = Branch::create(['name' => 'Lahore Campus', 'code' => 'LHR', 'city' => 'Lahore']);
        $this->multan = Branch::create(['name' => 'Multan Campus', 'code' => 'MUX', 'city' => 'Multan']);
    }

    /** @param  array<int, Branch>  $branches */
    private function userIn(array $branches, array $attributes = []): User
    {
        $user = $this->userWith([$this->administrator()], $attributes);
        $user->branches()->attach(collect($branches)->pluck('id'));

        return $user->fresh();
    }

    private function form(User $user, array $values = []): array
    {
        return $values + ['name' => $user->name, 'email' => $user->email];
    }

    public function test_adding_and_changing_a_branch(): void
    {
        $this->actingAs($this->superAdmin());

        $id = $this->postJson('/api/branches', self::FORM)
            ->assertCreated()
            ->assertJsonPath('data.code', 'KHI')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.users_count', 0)
            ->json('data.id');
        $this->putJson("/api/branches/{$id}", self::FORM + ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
        $this->getJson("/api/branches/{$id}/activities")
            ->assertOk()
            ->assertJsonPath('data.0.changes', [['field' => 'status', 'old' => 'Active', 'new' => 'Paused']]);

        $this->postJson('/api/branches', self::FORM)->assertJsonValidationErrors(['name', 'code']);
        $this->postJson('/api/branches', ['code' => 'A B', 'phone' => 'x'])
            ->assertJsonValidationErrors(['name', 'code', 'city', 'phone']);
    }

    public function test_search_and_filters(): void
    {
        $this->multan->update(['is_active' => false]);
        $this->actingAs($this->superAdmin());

        foreach (['' => 2, 'search=lhr' => 1, 'search=campus' => 2, 'is_active=0' => 1, 'is_active=' => 2] as $query => $count) {
            $this->getJson("/api/branches?{$query}")->assertOk()->assertJsonCount($count, 'data');
        }
    }

    public function test_a_branch_with_people_is_not_deleted(): void
    {
        $user = $this->userIn([$this->lahore]);
        $this->actingAs($this->superAdmin());

        $this->deleteJson("/api/branches/{$this->lahore->id}")->assertJsonValidationErrorFor('branch');
        $this->deleteJson("/api/users/{$user->id}")->assertOk();
        $this->deleteJson("/api/branches/{$this->lahore->id}")->assertOk();
        $this->assertModelMissing($this->lahore);
    }

    public function test_who_may_use_the_branches_page(): void
    {
        $url = "/api/branches/{$this->lahore->id}";

        $this->actingAs($this->userWith([$this->administrator()]));
        $this->getJson('/api/branches')->assertForbidden();

        $this->actingAs($this->userWhoCan('branches.view'));
        $this->getJson('/api/branches')->assertOk()->assertJsonPath('data.0.can', ['update' => false, 'delete' => false]);
        $this->getJson('/api/branch-options')->assertForbidden();
        $this->postJson('/api/branches', self::FORM)->assertForbidden();
        $this->putJson($url, self::FORM)->assertForbidden();
        $this->deleteJson($url)->assertForbidden();
    }

    public function test_giving_a_user_branches(): void
    {
        $user = $this->userWith([$this->administrator()]);
        $url = "/api/users/{$user->id}";
        $this->actingAs($this->superAdmin());

        $this->putJson($url, $this->form($user, ['branches' => [$this->multan->id, $this->lahore->id]]))
            ->assertOk()
            ->assertJsonPath('data.branches.*.name', ['Lahore Campus', 'Multan Campus']);
        $this->getJson("{$url}/activities")
            ->assertJsonPath('data.0.changes.0.field', 'branches')
            ->assertJsonPath('data.0.changes.0.new', ['Lahore Campus', 'Multan Campus']);

        // Left out, they stay.
        $this->putJson($url, $this->form($user))->assertOk()->assertJsonCount(2, 'data.branches');

        // A paused branch stays on those who have it, but is not given.
        $this->multan->update(['is_active' => false]);
        $this->putJson($url, $this->form($user, ['branches' => [$this->multan->id]]))
            ->assertOk()
            ->assertJsonCount(1, 'data.branches');
        $other = $this->userWith([]);
        foreach ([$this->multan->id, 9999] as $id) {
            $this->putJson("/api/users/{$other->id}", $this->form($other, ['branches' => [$id]]))
                ->assertJsonValidationErrorFor('branches');
        }
    }

    public function test_people_see_only_the_users_of_their_branches(): void
    {
        $mine = $this->userIn([$this->lahore]);
        $both = $this->userIn([$this->lahore, $this->multan]);
        $theirs = $this->userIn([$this->multan]);
        $nowhere = $this->userWith([]);
        $viewer = $this->userIn([$this->lahore]);
        $this->actingAs($viewer);

        $ids = fn (string $query = '') => $this->getJson("/api/users?{$query}")->assertOk()->collect('data')->pluck('id')->sort()->values()->all();

        $this->assertSame([$mine->id, $both->id, $nowhere->id, $viewer->id], $ids());
        $this->assertSame([$both->id], $ids("branch_id={$this->multan->id}"));
        $this->getJson("/api/users/{$mine->id}")->assertOk();
        $this->getJson("/api/users/{$theirs->id}")->assertForbidden();
        $this->getJson("/api/users/{$theirs->id}/activities")->assertForbidden();
        $this->assertSame(['Lahore Campus'], $this->getJson('/api/branch-options')->json('data.*.name'));

        $this->actingAs($this->superAdmin());
        $this->assertCount(6, $ids());
        $this->assertSame(['Lahore Campus', 'Multan Campus'], $this->getJson('/api/branch-options')->json('data.*.name'));
    }

    public function test_nobody_changes_a_user_of_a_branch_they_are_not_in(): void
    {
        $this->actingAs($this->userIn([$this->lahore]));

        foreach ([[$this->multan], [$this->lahore, $this->multan]] as $branches) {
            $user = $this->userIn($branches);
            $this->putJson("/api/users/{$user->id}", $this->form($user))->assertForbidden();
        }

        $user = $this->userIn([$this->lahore]);
        $this->putJson("/api/users/{$user->id}", $this->form($user, ['name' => 'Renamed']))->assertOk();
    }

    public function test_nobody_gives_a_branch_they_are_not_in(): void
    {
        $me = $this->userIn([$this->lahore]);
        $this->actingAs($me);
        $new = ['name' => 'New', 'email' => 'new@x.test'] + $this->password();

        $this->postJson('/api/users', $new + ['branches' => [$this->multan->id]])->assertJsonValidationErrorFor('branches');
        // A user without a branch would be seen in every branch.
        $this->postJson('/api/users', $new)->assertJsonValidationErrorFor('branches');
        $this->postJson('/api/users', $new + ['branches' => [$this->lahore->id]])->assertCreated();

        $this->putJson("/api/users/{$me->id}", $this->form($me, ['branches' => []]))->assertJsonValidationErrorFor('branches');
        $this->putJson("/api/users/{$me->id}", $this->form($me, ['branches' => [$this->lahore->id]]))->assertOk();
    }
}
