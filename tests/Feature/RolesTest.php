<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Services\ModuleService;
use Database\Seeders\RoleSeeder;
use Tests\ModuleTestCase;

class RolesTest extends ModuleTestCase
{
    private function form(array $values = []): array
    {
        return $values + ['portal_id' => $this->home->id, 'name' => 'Librarian', 'permissions' => []];
    }

    public function test_adding_a_role(): void
    {
        $this->actingAs($this->superAdmin());

        $this->postJson('/api/roles', $this->form(['permissions' => ['users.view']]))
            ->assertCreated()
            ->assertJsonPath('data.permissions', ['users.view'])
            ->assertJsonPath('data.users_count', 0);

        $this->postJson('/api/roles', $this->form())->assertJsonValidationErrorFor('name');
        $this->postJson('/api/roles', $this->form(['name' => 'Other', 'permissions' => ['hack.all']]))
            ->assertJsonValidationErrorFor('permissions.0');
    }

    public function test_changing_a_role_changes_what_its_users_may_do(): void
    {
        $role = $this->role(['users.view'], name: 'Librarian');
        $user = $this->userWith([$role]);
        $this->actingAs($user)->getJson('/api/users')->assertOk();

        $this->actingAs($this->superAdmin())
            ->putJson("/api/roles/{$role->id}", $this->form(['permissions' => ['dashboard.view']]))
            ->assertOk()
            ->assertJsonPath('data.users_count', 1);

        $this->actingAs($user->fresh())->getJson('/api/users')->assertForbidden();
    }

    public function test_a_role_in_use_is_not_deleted(): void
    {
        $role = $this->role([]);
        $user = $this->userWith([$role]);
        $this->actingAs($this->superAdmin());

        $this->deleteJson("/api/roles/{$role->id}")
            ->assertStatus(422)
            ->assertJsonPath('message', 'This role is given to 1 user. Give them another role first.');

        $user->delete();
        $this->deleteJson("/api/roles/{$role->id}")->assertOk();
    }

    public function test_the_super_admin_role_is_fixed(): void
    {
        $id = Role::findByName(Role::SUPER_ADMIN)->id;
        $superAdmin = $this->superAdmin();
        $this->actingAs($superAdmin);

        $this->putJson("/api/roles/{$id}", $this->form())->assertStatus(422);
        $this->deleteJson("/api/roles/{$id}")->assertStatus(422);
        $this->postJson('/api/roles', $this->form(['name' => Role::SUPER_ADMIN]))->assertJsonValidationErrorFor('name');

        $this->actingAs($this->userWhoCan('roles.view', 'roles.edit', 'roles.delete'));
        $this->putJson("/api/roles/{$id}", $this->form())->assertForbidden();
        $this->deleteJson("/api/roles/{$id}")->assertForbidden();
    }

    public function test_a_default_role_keeps_its_name_and_is_not_deleted(): void
    {
        $url = '/api/roles/'.Role::findByName('Teacher')->id;
        $this->actingAs($this->superAdmin());

        $this->getJson($url)
            ->assertJsonPath('data.is_default', true)
            ->assertJsonPath('data.can', ['update' => true, 'delete' => false]);
        $this->putJson($url, $this->form())->assertJsonValidationErrorFor('name');
        $this->deleteJson($url)->assertStatus(422);

        // What it may do can still be chosen.
        $this->putJson($url, $this->form(['name' => 'Teacher', 'permissions' => ['dashboard.view']]))
            ->assertOk()
            ->assertJsonPath('data.permissions', ['dashboard.view']);
    }

    public function test_an_added_role_is_not_a_default_one(): void
    {
        $this->actingAs($this->superAdmin())
            ->postJson('/api/roles', $this->form(['is_default' => true]))
            ->assertCreated()
            ->assertJsonPath('data.is_default', false)
            ->assertJsonPath('data.can.delete', true);
    }

    public function test_a_super_admin_has_every_permission(): void
    {
        $permissions = $this->actingAs($this->superAdmin())->getJson('/api/user')->json('permissions');

        $this->assertEqualsCanonicalizing(app(ModuleService::class)->permissionNames()->all(), $permissions);
    }

    public function test_nobody_gives_a_role_more_access_than_their_own(): void
    {
        $own = $this->role(['roles.view', 'roles.edit']);
        $this->actingAs($this->userWith([$own]));

        $this->putJson("/api/roles/{$own->id}", $this->form(['permissions' => ['roles.view', 'users.delete']]))
            ->assertJsonValidationErrorFor('permissions');
        $this->putJson("/api/roles/{$this->administrator()->id}", $this->form())->assertForbidden();
        $this->postJson('/api/roles', $this->form())->assertForbidden();
        $this->getJson('/api/users')->assertForbidden();
        $this->getJson('/api/role-options')->assertForbidden();
    }

    public function test_adding_with_an_id_does_not_change_that_role(): void
    {
        $role = $this->role([], name: 'Existing');
        $this->actingAs($this->userWhoCan('roles.add'));

        $this->postJson('/api/roles', $this->form(['id' => $role->id, 'name' => 'Brand new']))->assertCreated();
        $this->assertSame('Existing', $role->fresh()->name);

        $this->putJson("/api/roles/{$role->id}", $this->form())->assertForbidden();
    }

    public function test_seeding_again_keeps_changed_roles(): void
    {
        $this->administrator()->syncPermissions(['dashboard.view']);

        $this->seed(RoleSeeder::class);

        $this->assertSame(['dashboard.view'], $this->administrator()->permissions->pluck('name')->all());
    }
}
