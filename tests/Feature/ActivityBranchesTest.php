<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use App\Support\CurrentBranch;
use Spatie\Activitylog\Models\Activity;
use Tests\ModuleTestCase;

/** The Activity Logs page shows people the history of their own branches. */
class ActivityBranchesTest extends ModuleTestCase
{
    private Branch $lahore;

    private Branch $multan;

    private User $boss;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lahore = Branch::create(['name' => 'Lahore Campus', 'code' => 'LHR', 'city' => 'Lahore']);
        $this->multan = Branch::create(['name' => 'Multan Campus', 'code' => 'MUX', 'city' => 'Multan']);
        $this->boss = $this->superAdmin();
        $this->actingAs($this->boss);

        $this->addUser('Ali', $this->lahore);
        $this->addUser('Bina', $this->multan);
        $this->addUser('Careem');
        $this->postJson('/api/portals', ['name' => 'HRM', 'slug' => 'HRM'])->assertCreated();
    }

    private function addUser(string $name, Branch ...$branches): int
    {
        return $this->postJson('/api/users', [
            'name' => $name,
            'email' => strtolower($name).'@x.test',
            'branches' => collect($branches)->pluck('id')->all(),
        ] + $this->password())->assertCreated()->json('data.id');
    }

    private function viewerIn(Branch ...$branches): User
    {
        $user = $this->userWhoCan('activity-logs.view');
        $user->branches()->attach(collect($branches)->pluck('id'));

        return $user->fresh();
    }

    /** @return array<int, string> whose history is listed, the newest first */
    private function names(string $query = ''): array
    {
        return $this->getJson("/api/activity-logs?{$query}")->assertOk()->json('data.*.name');
    }

    public function test_people_see_their_branches_and_what_belongs_to_none(): void
    {
        $this->assertSame(['HRM', 'Careem', 'Bina', 'Ali'], $this->names());

        $this->actingAs($this->viewerIn($this->lahore));
        $this->assertSame(['HRM', 'Careem', 'Ali'], $this->names());
        // Asking for another branch does not open it.
        $this->assertSame([], $this->names("branch_id={$this->multan->id}"));

        $this->actingAs($this->viewerIn($this->lahore, $this->multan));
        $this->assertSame(['HRM', 'Careem', 'Bina', 'Ali'], $this->names());

        $this->actingAs($this->viewerIn());
        $this->assertSame(['HRM', 'Careem'], $this->names());
    }

    public function test_an_entry_of_another_branch_does_not_open(): void
    {
        $entry = fn (string $name) => Activity::where('description', 'like', "{$name} %")->value('id');
        $this->actingAs($this->viewerIn($this->lahore));

        $this->getJson("/api/activity-logs/{$entry('Ali')}")->assertOk()->assertJsonPath('data.branches', ['Lahore Campus']);
        $this->getJson("/api/activity-logs/{$entry('Careem')}")->assertOk()->assertJsonPath('data.branches', []);
        $this->getJson("/api/activity-logs/{$entry('Bina')}")->assertForbidden();
    }

    public function test_the_top_bar_and_the_filter_narrow_the_list(): void
    {
        $this->assertSame(['Bina'], $this->names("branch_id={$this->multan->id}"));
        $this->getJson('/api/activity-logs?branch_id=x')->assertJsonValidationErrorFor('branch_id');

        $this->withHeader(CurrentBranch::HEADER, (string) $this->lahore->id);
        $this->assertSame(['Ali'], $this->names());
    }

    public function test_someone_who_moved_is_in_the_history_of_both_branches(): void
    {
        $id = $this->addUser('Dua', $this->lahore);
        $form = ['name' => 'Dua', 'email' => 'dua@x.test'];
        $this->putJson("/api/users/{$id}", $form + ['branches' => [$this->multan->id]])->assertOk();
        $this->putJson("/api/users/{$id}", ['name' => 'Dua Khan', 'branches' => [$this->multan->id]] + $form)->assertOk();

        $this->assertSame(['Dua', 'Dua', 'Ali'], $this->names("branch_id={$this->lahore->id}"));
        $this->assertSame(['Dua Khan', 'Dua', 'Bina'], $this->names("branch_id={$this->multan->id}"));
    }

    public function test_the_history_of_a_branch_stays_after_it_is_deleted(): void
    {
        $id = $this->postJson('/api/branches', ['name' => 'Okara Campus', 'code' => 'OKR', 'city' => 'Okara'])->json('data.id');
        $this->deleteJson("/api/branches/{$id}")->assertOk();

        $this->assertSame(['Okara Campus', 'Okara Campus'], $this->names("branch_id={$id}"));
        $this->actingAs($this->viewerIn($this->lahore));
        $this->assertNotContains('Okara Campus', $this->names());
    }

    public function test_entries_from_before_there_were_branches_are_shown(): void
    {
        activity('portals')->performedOn($this->home)->event('updated')
            ->withProperties(['old' => [], 'attributes' => [], 'name' => 'Old entry', 'portals' => [], 'by' => null])
            ->log('Old entry updated by System');
        $this->actingAs($this->viewerIn($this->lahore));

        $this->assertSame('Old entry', $this->names()[0]);
    }

    public function test_the_filter_of_the_page_gets_the_viewers_branches(): void
    {
        $this->actingAs($this->viewerIn($this->lahore));

        $this->getJson('/api/branch-options')->assertOk()->assertJsonPath('data.*.name', ['Lahore Campus']);
    }
}
