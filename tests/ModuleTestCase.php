<?php

namespace Tests;

use App\Models\Portal;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * For the tests of the modules: starts with this app's portal, its modules and
 * the first roles, and makes the users to test with.
 */
abstract class ModuleTestCase extends TestCase
{
    use RefreshDatabase;

    /** The portal this app runs as. */
    protected Portal $home;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->home = Portal::current();
    }

    protected function superAdmin(array $attributes = []): User
    {
        return $this->userWith([Role::findByName(Role::SUPER_ADMIN)], $attributes);
    }

    protected function administrator(): Role
    {
        return Role::findByName(Role::ADMINISTRATOR);
    }

    /** @param  array<int, Role>  $roles */
    protected function userWith(array $roles, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);

        foreach ($roles as $role) {
            $user->portalRoles()->attach($role, ['portal_id' => $role->portal_id ?? $this->home->id]);
        }

        return $user->fresh();
    }

    /** Someone with the least there is to sign in with. */
    protected function member(array $attributes = []): User
    {
        return $this->userWith([$this->role(['dashboard.view'])], $attributes);
    }

    protected function userWhoCan(string ...$permissions): User
    {
        return $this->userWith([$this->role($permissions)]);
    }

    /** @param  array<int, string>  $permissions */
    protected function role(array $permissions, ?Portal $portal = null, ?string $name = null): Role
    {
        $role = Role::create([
            'name' => $name ?? 'Role '.uniqid(),
            'portal_id' => ($portal ?? $this->home)->id,
        ]);

        return $role->syncPermissions($permissions);
    }

    /** Continues as if this were the app of another portal. */
    protected function runAs(Portal $portal): void
    {
        config(['app.portal_slug' => $portal->slug]);
        setPermissionsTeamId(null);
    }

    /** @return array<string, string> the two password fields of a form */
    protected function password(string $password = 'Long-pass-word-1'): array
    {
        return ['password' => $password, 'password_confirmation' => $password];
    }
}
