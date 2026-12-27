<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\Permission;
use App\Models\Portal;
use App\Services\ModuleService;
use Tests\ModuleTestCase;

class PermissionsTest extends ModuleTestCase
{
    public function test_permissions_can_only_be_viewed(): void
    {
        $permission = Permission::findByName('users.view');
        $url = "/api/permissions/{$permission->id}";
        $this->actingAs($this->superAdmin());

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('data.portals', [$this->home->name])
            ->assertJsonPath('data.can', ['update' => false, 'delete' => false]);
        $this->postJson('/api/permissions', ['name' => 'users.x'])->assertStatus(405);
        $this->putJson($url, ['name' => 'x'])->assertStatus(405);
        $this->deleteJson($url)->assertStatus(405);
        $this->assertModelExists($permission);
    }

    public function test_who_may_see_them(): void
    {
        $forRoleForm = "/api/permission-modules?portal_id={$this->home->id}";

        $this->actingAs($this->userWith([$this->administrator()]));
        $this->getJson('/api/permissions')->assertForbidden();
        $this->getJson($forRoleForm)->assertForbidden();

        $this->actingAs($this->userWhoCan('roles.view', 'roles.add'));
        $this->getJson('/api/permissions')->assertForbidden();
        $this->getJson($forRoleForm)->assertOk();

        $this->actingAs($this->userWhoCan('permissions.view'));
        $this->getJson('/api/permissions')->assertOk();
        $this->getJson($forRoleForm)->assertForbidden();
    }

    public function test_sync_adds_what_the_code_has(): void
    {
        Permission::findByName('roles.view')->delete();

        $this->assertSame(['roles.view'], app(ModuleService::class)->sync($this->home)['added']->all());
        $this->artisan('modules:sync')->expectsOutput('0 permissions added, 0 removed.')->assertSuccessful();
    }

    public function test_sync_removes_only_what_nobody_uses(): void
    {
        $names = ['users.unused', 'users.in-role', 'users.direct', 'hrm.view'];
        collect($names)->each(fn (string $name) => Permission::create(['name' => $name]));

        $this->administrator()->givePermissionTo('users.in-role');
        $this->userWith([])->givePermissionTo('users.direct');
        $hrm = Portal::create(['name' => 'HRM', 'slug' => 'HRM']);
        Module::create(['portal_id' => $hrm->id, 'key' => 'hrm', 'label' => 'HRM', 'group' => 'HR', 'actions' => ['view']]);
        // In the code, but in no role.
        Permission::findByName('users.edit')->roles()->detach();

        $sync = fn () => app(ModuleService::class)->sync($this->home)['removed']->all();

        $this->assertSame(['users.unused'], $sync());
        $this->assertDatabaseHas('permissions', ['name' => 'users.edit']);

        $this->administrator()->revokePermissionTo('users.in-role');
        $this->assertSame(['users.in-role'], $sync());
    }
}
