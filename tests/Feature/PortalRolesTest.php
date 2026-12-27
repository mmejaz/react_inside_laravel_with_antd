<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\Permission;
use App\Models\Portal;
use App\Models\Role;
use App\Models\User;
use Tests\ModuleTestCase;

/** Each role works in one portal: this app's, or another one, here called HRM. */
class PortalRolesTest extends ModuleTestCase
{
    private Portal $hrm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hrm = Portal::create(['name' => 'HRM', 'slug' => 'HRM']);

        // What modules:sync writes when it runs in the HRM app.
        foreach (['employees' => ['view', 'edit'], 'users' => ['view', 'add']] as $key => $actions) {
            $module = Module::create([
                'portal_id' => $this->hrm->id,
                'key' => $key,
                'label' => ucfirst($key),
                'group' => 'HR',
                'actions' => $actions,
            ]);
            $module->permissionNames()->each(fn (string $name) => Permission::firstOrCreate(['name' => $name]));
        }
    }

    /** What the user form sends. */
    private function form(User $user, array $values = []): array
    {
        return $values + ['name' => $user->name, 'email' => $user->email];
    }

    public function test_a_role_works_in_its_own_portal_only(): void
    {
        $user = $this->userWith([$this->role(['dashboard.view']), $this->role(['users.view', 'employees.view'], $this->hrm)]);

        $this->actingAs($user)->getJson('/api/users')->assertForbidden();
        $this->getJson('/api/user')->assertJson(['permissions' => ['dashboard.view'], 'is_super_admin' => false]);

        $this->runAs($this->hrm);
        $user = $user->fresh();
        $this->assertTrue($user->can('employees.view'));
        $this->assertFalse($user->can('users.delete'));
        $this->actingAs($user)->getJson('/api/users')->assertOk();
    }

    public function test_a_super_admin_is_one_in_every_portal(): void
    {
        $superAdmin = $this->superAdmin();

        $this->runAs($this->hrm);

        $this->assertTrue($superAdmin->fresh()->can('employees.edit'));
        $this->actingAs($superAdmin->fresh())->getJson('/api/roles')->assertOk();
    }

    public function test_two_portals_may_have_a_role_of_the_same_name(): void
    {
        $this->actingAs($this->superAdmin());
        $form = ['name' => 'Manager', 'permissions' => ['users.view']];

        foreach ([$this->home, $this->hrm] as $portal) {
            $this->postJson('/api/roles', $form + ['portal_id' => $portal->id])
                ->assertCreated()
                ->assertJsonPath('data.portal.name', $portal->name);
        }

        $this->postJson('/api/roles', $form + ['portal_id' => $this->hrm->id])->assertJsonValidationErrorFor('name');
        $this->postJson('/api/roles', $form)->assertJsonValidationErrorFor('portal_id');
        $this->getJson("/api/roles?portal_id={$this->hrm->id}")->assertJsonCount(1, 'data');
    }

    public function test_a_role_has_only_permissions_of_its_portal_and_stays_there(): void
    {
        $role = $this->role([], $this->hrm, 'Manager');
        $this->actingAs($this->superAdmin());

        $this->postJson('/api/roles', ['portal_id' => $this->hrm->id, 'name' => 'Bad', 'permissions' => ['roles.view']])
            ->assertJsonValidationErrorFor('permissions.0');
        $this->putJson("/api/roles/{$role->id}", [
            'portal_id' => $this->home->id,
            'name' => 'Manager',
            'permissions' => ['employees.view'],
        ])->assertOk()->assertJsonPath('data.portal.name', 'HRM');
    }

    public function test_a_user_has_one_role_in_each_portal(): void
    {
        $user = $this->userWith([]);
        $here = $this->role([]);
        $there = $this->role([], $this->hrm);
        $url = "/api/users/{$user->id}";
        $this->actingAs($this->superAdmin());

        $this->putJson($url, $this->form($user, ['roles' => [$here->id, $there->id]]))
            ->assertOk()
            ->assertJsonCount(2, 'data.roles');
        $this->assertDatabaseHas('model_has_roles', [
            'model_id' => $user->id,
            'role_id' => $there->id,
            'portal_id' => $this->hrm->id,
        ]);

        $second = $this->role([]);
        foreach ([[$here->id, $second->id], [999]] as $roles) {
            $this->putJson($url, $this->form($user, ['roles' => $roles]))->assertJsonValidationErrorFor('roles');
        }
        $this->putJson($url, $this->form($user, ['roles' => ['abc']]))->assertJsonValidationErrorFor('roles.0');

        $this->putJson($url, $this->form($user, ['roles' => [$here->id]]))
            ->assertJsonCount(1, 'data.roles')
            ->assertJsonPath('data.roles.0.portal.name', $this->home->name);
        // Without the field, the roles stay.
        $this->putJson($url, $this->form($user))->assertOk()->assertJsonCount(1, 'data.roles');

        $this->getJson("/api/users?portal_id={$this->home->id}")->assertJsonPath('data.*.id', [$user->id]);
        $this->getJson("/api/users?portal_id={$this->hrm->id}")->assertJsonCount(0, 'data');
    }

    public function test_making_a_super_admin_and_back_keeps_the_roles(): void
    {
        $user = $this->userWith([$this->role([])]);
        $this->actingAs($this->superAdmin());

        foreach ([true, false] as $isSuperAdmin) {
            $this->putJson("/api/users/{$user->id}", $this->form($user, ['is_super_admin' => $isSuperAdmin]))
                ->assertOk()
                ->assertJsonPath('data.is_super_admin', $isSuperAdmin)
                ->assertJsonCount(1, 'data.roles');
        }
    }

    public function test_full_access_here_gives_none_in_another_portal(): void
    {
        $role = $this->role(['employees.view'], $this->hrm, 'HR staff');
        $member = $this->userWith([$role]);
        $plain = $this->userWith([]);
        $me = $this->userWhoCan('users.view', 'users.add', 'users.edit', 'roles.view', 'roles.add', 'roles.edit');
        $this->actingAs($me);

        foreach ([$role, Role::findByName(Role::SUPER_ADMIN)] as $given) {
            $this->putJson("/api/users/{$plain->id}", $this->form($plain, ['roles' => [$given->id]]))
                ->assertJsonValidationErrorFor('roles');
        }
        $this->putJson("/api/users/{$me->id}", $this->form($me, ['roles' => [$role->id]]))
            ->assertJsonValidationErrorFor('roles');
        $this->putJson("/api/users/{$plain->id}", $this->form($plain, ['is_super_admin' => true]))
            ->assertJsonValidationErrorFor('is_super_admin');
        $this->putJson("/api/users/{$member->id}", $this->form($member, $this->password()))->assertForbidden();

        $this->putJson("/api/roles/{$role->id}", ['name' => 'HR staff', 'permissions' => []])->assertForbidden();
        $this->postJson('/api/roles', ['portal_id' => $this->hrm->id, 'name' => 'Mine', 'permissions' => ['users.view']])
            ->assertJsonValidationErrorFor('permissions');

        // The forms offer nothing there either.
        $portals = $this->getJson('/api/role-options')->collect('data')->keyBy('name');
        $this->assertSame([], $portals['HRM']['roles']);
        $this->getJson("/api/permission-modules?portal_id={$this->hrm->id}")
            ->assertJsonPath('data.*.can_give', [[], []]);
    }

    public function test_a_role_in_another_portal_gives_access_up_to_that_role(): void
    {
        $staff = $this->role(['employees.view'], $this->hrm);
        $boss = $this->role(['employees.view', 'employees.edit'], $this->hrm);
        $plain = $this->userWith([]);
        $this->actingAs($this->userWith([$this->role(['users.view', 'users.edit']), $staff]));

        $this->putJson("/api/users/{$plain->id}", $this->form($plain, ['roles' => [$staff->id]]))->assertOk();
        $this->putJson("/api/users/{$plain->id}", $this->form($plain, ['roles' => [$boss->id]]))
            ->assertJsonValidationErrorFor('roles');
    }

    public function test_permissions_are_listed_by_portal(): void
    {
        $this->actingAs($this->superAdmin());

        $this->getJson("/api/permissions?portal_id={$this->hrm->id}&search=users.view")
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.portals', [$this->home->name, 'HRM'])
            ->assertJsonPath('data.0.module', 'Users');
        $this->getJson('/api/permission-modules')->assertJsonValidationErrorFor('portal_id');
    }

    public function test_who_may_see_the_portal_names(): void
    {
        $this->actingAs($this->superAdmin())->getJson('/api/portal-options')->assertOk()->assertJsonCount(2, 'data');
        $this->actingAs($this->userWhoCan('activity-logs.view'))->getJson('/api/portal-options')->assertOk();
        $this->actingAs($this->member())->getJson('/api/portal-options')->assertForbidden();
    }

    public function test_deleting_a_portal_deletes_its_modules(): void
    {
        $this->actingAs($this->superAdmin())->deleteJson("/api/portals/{$this->hrm->id}")->assertOk();

        $this->assertDatabaseMissing('modules', ['portal_id' => $this->hrm->id]);
    }

    public function test_sync_leaves_other_portals_alone(): void
    {
        $this->artisan('modules:sync')->assertSuccessful();
        $this->assertSame(['view', 'edit'], Module::firstWhere('key', 'employees')->actions);

        config(['app.portal_slug' => 'NOPE']);
        $this->artisan('modules:sync')->assertFailed();
    }
}
