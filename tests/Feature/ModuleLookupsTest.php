<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\Portal;
use App\Services\ModuleService;
use Tests\ModuleTestCase;

/** The Module Lookups page: which modules each portal shows. */
class ModuleLookupsTest extends ModuleTestCase
{
    private Module $users;

    private Module $library;

    protected function setUp(): void
    {
        parent::setUp();

        $other = Portal::create(['name' => 'Library Portal', 'slug' => 'LIBRARY']);
        $this->library = Module::create(['portal_id' => $other->id, 'key' => 'books', 'label' => 'Books', 'group' => 'Library', 'actions' => ['view']]);
        $this->users = Module::where('portal_id', $this->home->id)->firstWhere('key', 'users');
    }

    /** @return array<int, string> */
    private function hiddenModules(): array
    {
        return $this->getJson('/api/user')->assertOk()->json('hidden_modules');
    }

    public function test_hiding_and_showing_a_module(): void
    {
        $this->actingAs($this->superAdmin());

        $this->postJson("/api/modules/{$this->users->id}/hide")
            ->assertOk()
            ->assertJsonPath('data.is_hidden', true)
            ->assertJsonPath('message', "Users is hidden in {$this->home->name}.");
        $this->assertSame(['users'], $this->hiddenModules());
        $this->getJson("/api/modules/{$this->users->id}/activities")
            ->assertOk()
            ->assertJsonPath('data.0.changes', [['field' => 'menu', 'old' => 'Shown', 'new' => 'Hidden']])
            ->assertJsonPath('data.0.portals', [$this->home->name]);

        $this->postJson("/api/modules/{$this->users->id}/show")->assertOk()->assertJsonPath('data.is_hidden', false);
        $this->assertSame([], $this->hiddenModules());
    }

    public function test_it_changes_only_its_own_portal(): void
    {
        $this->actingAs($this->superAdmin());
        $this->postJson("/api/modules/{$this->library->id}/hide")->assertOk();

        $this->assertSame([], $this->hiddenModules());
        $this->runAs($this->library->portal);
        $this->assertSame(['books'], $this->hiddenModules());
    }

    public function test_a_sync_keeps_a_module_hidden(): void
    {
        $this->users->update(['is_hidden' => true]);

        app(ModuleService::class)->sync($this->home);

        $this->assertTrue($this->users->fresh()->is_hidden);
    }

    public function test_the_lookups_page_itself_cannot_be_hidden(): void
    {
        $lookups = Module::firstWhere('key', Module::LOOKUPS);
        $this->actingAs($this->superAdmin());

        $this->getJson("/api/modules/{$lookups->id}")->assertOk()->assertJsonPath('data.can.hide', false);
        $this->postJson("/api/modules/{$lookups->id}/hide")->assertJsonValidationErrorFor('module');
        $this->assertFalse($lookups->fresh()->is_hidden);
    }

    public function test_search_and_filters(): void
    {
        $this->library->update(['is_hidden' => true]);
        // It left the code.
        Module::firstWhere('key', 'roles')->update(['actions' => []]);
        $this->actingAs($this->superAdmin());
        $keys = fn (string $query) => $this->getJson("/api/modules?per_page=100&{$query}")->assertOk()->json('data.*.key');

        $this->assertSame(['books'], $keys('is_hidden=1'));
        $this->assertSame(['books'], $keys("portal_id={$this->library->portal_id}"));
        $this->assertSame(['users'], $keys('search=user'));
        $this->assertNotContains('books', $keys('is_hidden=0'));
        $this->assertNotContains('roles', $keys(''));
    }

    public function test_who_may_use_it(): void
    {
        $url = "/api/modules/{$this->users->id}";

        $this->actingAs($this->userWith([$this->administrator()]));
        $this->getJson('/api/modules')->assertForbidden();
        $this->postJson("{$url}/hide")->assertForbidden();

        $this->actingAs($this->userWhoCan('modules.view'));
        $this->getJson('/api/modules')->assertOk()->assertJsonPath('data.0.can.hide', false);
        $this->getJson('/api/portal-options')->assertOk();
        $this->postJson("{$url}/hide")->assertForbidden();

        $this->actingAs($this->userWhoCan('modules.view', 'modules.edit'));
        $this->postJson("{$url}/hide")->assertOk();
        // Modules come from the code.
        $this->deleteJson($url)->assertStatus(405);
        $this->postJson('/api/modules')->assertStatus(405);
    }
}
