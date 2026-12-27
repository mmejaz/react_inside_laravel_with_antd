<?php

namespace Tests\Feature;

use App\Models\Portal;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;
use Tests\ModuleTestCase;

/** The history of one record. */
class ActivityTest extends ModuleTestCase
{
    private User $boss;

    protected function setUp(): void
    {
        parent::setUp();

        $this->boss = $this->superAdmin(['name' => 'Boss']);
        $this->actingAs($this->boss);
    }

    /** @return array<int, array<string, mixed>> the record's entries, the newest first */
    private function historyOf(string $record): array
    {
        return $this->getJson("/api/{$record}/activities")->assertOk()->json('data');
    }

    /** @return array<string, array{mixed, mixed}> each changed field with its old and new value */
    private function changesOf(array $entry): array
    {
        return collect($entry['changes'])
            ->mapWithKeys(fn (array $change) => [$change['field'] => [$change['old'], $change['new']]])
            ->all();
    }

    public function test_a_users_history(): void
    {
        $form = ['name' => 'Ali', 'email' => 'ali@x.test', 'roles' => []];
        $id = $this->postJson('/api/users', $form + $this->password())->assertCreated()->json('data.id');

        $form = ['name' => 'Ali Khan', 'roles' => [$this->administrator()->id]] + $form;
        $this->putJson("/api/users/{$id}", $form + $this->password('Other-pass-1'))->assertOk();
        // Nothing is different, so nothing is written down.
        $this->putJson("/api/users/{$id}", $form)->assertOk();

        [$changed, $added] = $history = $this->historyOf("users/{$id}");
        $this->assertCount(2, $history);

        $this->assertSame('updated', $changed['event']);
        $this->assertSame(['name' => 'Boss', 'email' => $this->boss->email], $changed['by']);
        $this->assertSame(['Password changed'], $changed['notes']);
        $this->assertSame([
            'name' => ['Ali', 'Ali Khan'],
            'roles' => [[], ["{$this->home->name}: Administrator"]],
        ], $this->changesOf($changed));

        $this->assertSame('created', $added['event']);
        $this->assertSame([], $added['notes']);
        // No roles at first is not a change.
        $this->assertSame(['name', 'email'], array_keys($this->changesOf($added)));
    }

    public function test_secrets_are_never_written_down(): void
    {
        $user = $this->postJson('/api/users', ['name' => 'Ali', 'email' => 'ali@x.test'] + $this->password())->json('data.id');
        $portal = $this->postJson('/api/portals', ['name' => 'HRM', 'slug' => 'HRM'])->json('data.id');
        $this->postJson("/api/portals/{$portal}/regenerate-key")->assertOk();

        $history = Activity::all()->toJson();
        $this->assertStringNotContainsString($this->password()['password'], $history);
        $this->assertStringNotContainsString(User::find($user)->password, $history);
        $this->assertStringNotContainsString(Portal::find($portal)->maintenance_secret_key, $history);
    }

    public function test_new_permissions_are_in_the_roles_history(): void
    {
        $role = $this->role(['users.view', 'users.add'], name: 'Clerk');

        $this->travel(1)->hours();
        $this->putJson("/api/roles/{$role->id}", ['name' => 'Clerk', 'permissions' => ['users.view', 'users.edit']])
            ->assertOk();

        $this->assertSame(
            ['permissions' => [['users.add', 'users.view'], ['users.edit', 'users.view']]],
            $this->changesOf($this->historyOf("roles/{$role->id}")[0]),
        );
        $this->assertTrue($role->fresh()->updated_at->gt($role->created_at));
    }

    public function test_a_portals_history(): void
    {
        $id = $this->postJson('/api/portals', ['name' => 'HRM', 'slug' => 'HRM'])->json('data.id');
        // The second time it is closed already.
        $this->postJson("/api/portals/{$id}/take-down")->assertOk();
        $this->postJson("/api/portals/{$id}/take-down")->assertOk();
        $this->postJson("/api/portals/{$id}/regenerate-key")->assertOk();

        [$newKey, $closed] = $history = $this->historyOf("portals/{$id}");
        $this->assertCount(3, $history);
        $this->assertSame([], $newKey['changes']);
        $this->assertSame(['Bypass key changed'], $newKey['notes']);
        $this->assertSame(['state' => ['Online', 'Maintenance']], $this->changesOf($closed));

        $this->getJson("/api/portals/{$id}/activities?per_page=2")
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('created_by', 'Boss');
    }

    public function test_a_refused_change_leaves_no_entry(): void
    {
        $this->deleteJson("/api/portals/{$this->home->id}")->assertStatus(422);
        $this->postJson("/api/portals/{$this->home->id}/take-down")->assertStatus(422);

        $this->assertSame(0, Activity::count());
    }

    public function test_a_deleted_records_entry_keeps_its_values(): void
    {
        $user = $this->userWith([], ['name' => 'Ali']);

        $this->deleteJson("/api/users/{$user->id}")->assertOk();

        $entry = Activity::latest('id')->first();
        $this->assertSame('deleted', $entry->event);
        $this->assertSame('Ali', $entry->properties['old']['name']);
        $this->getJson("/api/users/{$user->id}/activities")->assertNotFound();
    }

    public function test_only_those_who_may_see_the_record_see_its_history(): void
    {
        $url = "/api/users/{$this->boss->id}/activities";

        $this->actingAs($this->member())->getJson($url)->assertForbidden();
        $this->app['auth']->guard('web')->logout();
        $this->getJson($url)->assertUnauthorized();
    }
}
