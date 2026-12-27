<?php

namespace Tests\Feature;

use App\Models\Portal;
use Tests\ModuleTestCase;

/** The Activity Logs page: the history of every record. */
class ActivityLogsTest extends ModuleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->superAdmin(['name' => 'Boss', 'email' => 'boss@x.test']));
    }

    /** @return array<int, string> such as "Clerk created", the newest first */
    private function entries(string $query = ''): array
    {
        return $this->getJson("/api/activity-logs?{$query}")
            ->assertOk()
            ->collect('data')
            ->map(fn (array $entry) => "{$entry['name']} {$entry['event']}")
            ->all();
    }

    /** Adds, renames and deletes a role, then adds a portal. */
    private function makeHistory(): void
    {
        $form = ['portal_id' => $this->home->id, 'permissions' => ['users.view']];
        $role = $this->postJson('/api/roles', $form + ['name' => 'Clerk'])->assertCreated()->json('data.id');
        $this->putJson("/api/roles/{$role}", $form + ['name' => 'Clerks'])->assertOk();
        $this->deleteJson("/api/roles/{$role}")->assertOk();
        $this->postJson('/api/portals', ['name' => 'HRM', 'slug' => 'HRM'])->assertCreated();
    }

    public function test_search_and_filters(): void
    {
        $this->makeHistory();

        $this->assertSame(['HRM created', 'Clerks deleted', 'Clerks updated', 'Clerk created'], $this->entries());
        $this->assertCount(3, $this->entries('module=roles'));
        $this->assertSame(['Clerks deleted'], $this->entries('event=deleted'));
        $this->assertCount(3, $this->entries('search=clerk'));
        $this->assertCount(4, $this->entries('search=boss'));
        $this->assertSame([], $this->entries('search=nobody'));

        $this->getJson('/api/activity-logs?module=nope')->assertJsonValidationErrorFor('module');
        $this->getJson('/api/activity-logs?event=nope')->assertJsonValidationErrorFor('event');
    }

    public function test_viewing_an_entry(): void
    {
        $this->makeHistory();
        [$portalAdded, $roleDeleted] = $this->getJson('/api/activity-logs')->json('data');

        $this->assertTrue($portalAdded['record_exists']);
        $this->getJson("/api/activity-logs/{$roleDeleted['id']}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Clerks')
            ->assertJsonPath('data.record_exists', false)
            ->assertJsonPath('data.by.email', 'boss@x.test')
            ->assertJsonPath('data.can', ['update' => false, 'delete' => false]);
        $this->deleteJson("/api/activity-logs/{$roleDeleted['id']}")->assertStatus(405);
        $this->getJson('/api/activity-logs/9999')->assertNotFound();
    }

    public function test_an_entry_has_the_portals_from_before_and_after(): void
    {
        $hrm = Portal::create(['name' => 'HRM', 'slug' => 'HRM']);
        $user = $this->userWith([$this->administrator()], ['email' => 'ali@x.test']);
        $form = ['name' => 'Ali', 'email' => 'ali@x.test'];

        foreach ([[$this->role([], $hrm)->id], []] as $roles) {
            $this->putJson("/api/users/{$user->id}", $form + ['roles' => $roles])->assertOk();
        }
        $this->putJson("/api/users/{$user->id}", ['name' => 'No portal'] + $form)->assertOk();
        $this->putJson("/api/users/{$user->id}", $form + ['is_super_admin' => true])->assertOk();

        $portals = fn (string $query = '') => $this->getJson("/api/activity-logs?{$query}")->json('data.*.portals');

        $this->assertSame([['Every portal'], [], ['HRM'], [$this->home->name, 'HRM']], $portals());
        $this->assertCount(2, $portals("portal_id={$hrm->id}"));
        $this->assertCount(1, $portals("portal_id={$this->home->id}&module=users"));
        $this->assertSame([], $portals('portal_id=99'));
    }

    public function test_who_may_see_the_page(): void
    {
        $this->makeHistory();
        $entry = $this->getJson('/api/activity-logs')->json('data.0');

        $this->actingAs($this->userWhoCan('activity-logs.view'));
        $this->getJson('/api/activity-logs')->assertOk();
        // The record's own history is for those who may see the record.
        $this->getJson("/api/portals/{$entry['record_id']}/activities")->assertForbidden();

        $this->actingAs($this->userWhoCan('users.view'));
        $this->getJson('/api/activity-logs')->assertForbidden();
        $this->getJson("/api/activity-logs/{$entry['id']}")->assertForbidden();

        $this->app['auth']->guard('web')->logout();
        $this->getJson('/api/activity-logs')->assertUnauthorized();
    }
}
