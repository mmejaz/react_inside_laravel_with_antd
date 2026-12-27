<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\ModuleTestCase;

class UsersTest extends ModuleTestCase
{
    private function form(array $values = []): array
    {
        return $values + ['name' => 'New One', 'email' => 'New@Example.test'] + $this->password();
    }

    public function test_guests_and_users_without_the_permission_are_refused(): void
    {
        $this->getJson('/api/users')->assertUnauthorized();

        $user = $this->member();
        $this->actingAs($user);

        $this->getJson('/api/user')->assertOk()->assertJson(['permissions' => ['dashboard.view'], 'is_super_admin' => false]);

        foreach (['users', 'roles', 'role-options', "users/{$user->id}"] as $path) {
            $this->getJson("/api/{$path}")->assertForbidden();
        }

        $this->postJson('/api/users', [])->assertForbidden();
        $this->deleteJson("/api/users/{$user->id}")->assertForbidden();
    }

    public function test_adding_a_user(): void
    {
        $this->actingAs($this->superAdmin());

        $id = $this->postJson('/api/users', $this->form(['roles' => [$this->administrator()->id]]))
            ->assertCreated()
            ->assertJsonPath('data.email', 'new@example.test')
            ->assertJsonPath('data.roles.0.name', Role::ADMINISTRATOR)
            ->assertJsonMissingPath('data.password')
            ->json('data.id');

        $this->assertTrue(Hash::check($this->password()['password'], User::find($id)->password));

        $this->postJson('/api/users', $this->form())->assertJsonValidationErrorFor('email');
        $this->postJson('/api/users', $this->form(['email' => 'x@y.test', 'password_confirmation' => 'other']))
            ->assertJsonValidationErrorFor('password');
    }

    public function test_an_empty_password_keeps_the_old_one(): void
    {
        $user = $this->userWith([$this->administrator()]);

        $this->actingAs($this->superAdmin())
            ->putJson("/api/users/{$user->id}", [
                'name' => 'Renamed',
                'email' => $user->email,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Renamed')
            ->assertJsonPath('data.roles.0.id', $this->administrator()->id);

        $saved = $user->fresh();
        $this->assertSame($user->password, $saved->password);
        $this->assertSame($user->remember_token, $saved->remember_token);
    }

    public function test_a_new_password_ends_remember_me(): void
    {
        $user = $this->userWith([$this->administrator()]);

        $this->actingAs($this->superAdmin())
            ->putJson("/api/users/{$user->id}", $this->form(['roles' => []] + $this->password('Other-pass-1')))
            ->assertOk()
            ->assertJsonPath('data.roles', []);

        $saved = $user->fresh();
        $this->assertTrue(Hash::check('Other-pass-1', $saved->password));
        $this->assertNotSame($user->remember_token, $saved->remember_token);
    }

    public function test_the_list_has_pages_and_search(): void
    {
        User::factory(12)->create();
        $this->actingAs($this->superAdmin(['email' => 'boss@example.test']));

        $this->getJson('/api/users?per_page=5&page=2')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 13);
        $this->getJson('/api/users?search=boss@example.test')->assertJsonCount(1, 'data');
        // Emails are encrypted, so a part of one finds nothing.
        $this->getJson('/api/users?search=boss@exam')->assertJsonCount(0, 'data');
        $this->getJson('/api/users?per_page=1000')->assertStatus(422);
    }

    public function test_deleting_a_user_removes_their_roles(): void
    {
        $user = $this->userWith([$this->administrator()]);

        $this->actingAs($this->superAdmin())->deleteJson("/api/users/{$user->id}")->assertOk();

        $this->assertModelMissing($user);
        $this->assertDatabaseMissing('model_has_roles', ['model_id' => $user->id]);
    }

    public function test_nobody_changes_their_own_access(): void
    {
        $me = $this->superAdmin();
        $this->actingAs($me);
        $form = ['name' => 'Me', 'email' => $me->email];

        $this->deleteJson("/api/users/{$me->id}")->assertStatus(422);
        $this->putJson("/api/users/{$me->id}", $form + ['is_super_admin' => false])
            ->assertJsonValidationErrorFor('is_super_admin');
        $this->putJson("/api/users/{$me->id}", $form + ['roles' => [$this->administrator()->id]])
            ->assertJsonValidationErrorFor('roles');

        // The form sends both fields, also when they did not change.
        $this->putJson("/api/users/{$me->id}", $form + ['is_super_admin' => true, 'roles' => []])->assertOk();
        $this->assertTrue($me->fresh()->isSuperAdmin());
    }

    public function test_nobody_changes_a_user_with_more_access(): void
    {
        $superAdmin = $this->superAdmin();
        $boss = $this->userWhoCan('users.view', 'roles.edit');
        $direct = $this->userWith([]);
        $direct->givePermissionTo('roles.delete');

        $this->actingAs($this->userWith([$this->administrator()]));

        foreach ([$superAdmin, $boss, $direct] as $user) {
            $this->putJson("/api/users/{$user->id}", $this->form())->assertForbidden();
        }
    }

    public function test_nobody_gives_a_role_with_more_access_than_their_own(): void
    {
        $user = $this->userWith([]);
        $form = ['name' => 'Plain', 'email' => $user->email];
        $this->actingAs($this->userWith([$this->administrator()]));

        foreach ([Role::findByName(Role::SUPER_ADMIN), $this->role(['roles.edit'])] as $role) {
            $this->postJson('/api/users', $this->form(['roles' => [$role->id]]))->assertJsonValidationErrorFor('roles');
            $this->putJson("/api/users/{$user->id}", $form + ['roles' => [$role->id]])
                ->assertJsonValidationErrorFor('roles');
        }

        $this->assertSame(
            collect([Role::ADMINISTRATOR, ...RoleSeeder::WITHOUT_PERMISSIONS])->sort()->values()->all(),
            $this->getJson('/api/role-options')->assertOk()->json('data.0.roles.*.name'),
        );
        $this->putJson("/api/users/{$user->id}", $form + ['roles' => [$this->administrator()->id]])->assertOk();
    }

    public function test_each_row_says_what_the_viewer_may_do(): void
    {
        $superAdmin = $this->superAdmin();
        $user = $this->userWith([]);
        $this->actingAs($this->userWith([$this->administrator()]));

        $rows = $this->getJson('/api/users')->collect('data')->keyBy('id');

        $this->assertSame(['update' => false, 'delete' => false], $rows[$superAdmin->id]['can']);
        $this->assertSame(['update' => true, 'delete' => false], $rows[$user->id]['can']);
        $this->deleteJson("/api/users/{$user->id}")->assertForbidden();
    }
}
