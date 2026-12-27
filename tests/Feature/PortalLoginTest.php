<?php

namespace Tests\Feature;

use App\Models\Portal;
use App\Models\Role;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Tests\ModuleTestCase;

/** Only those with a permission in this portal can sign in to it. */
class PortalLoginTest extends ModuleTestCase
{
    private const REFUSED = 'Your account has no access to this portal. Ask an administrator for it.';

    private function login(User $user, string $password = 'password'): TestResponse
    {
        return $this->postJson('/login', ['email' => $user->email, 'password' => $password]);
    }

    private function assertRefused(User $user): void
    {
        $this->login($user)->assertUnprocessable()->assertJsonPath('errors.email', [self::REFUSED]);
        $this->assertGuest();
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_a_permission_in_this_portal_lets_a_user_in(): void
    {
        $this->login($this->member())->assertOk();

        $this->getJson('/api/user')->assertOk()->assertJsonPath('permissions', ['dashboard.view']);
    }

    public function test_without_one_they_stay_out(): void
    {
        $other = Portal::create(['name' => 'Other', 'slug' => 'OTHER']);

        $this->assertRefused($this->userWith([]));
        $this->assertRefused($this->userWith([$this->role([])]));
        $elsewhere = $this->userWith([$this->role(['dashboard.view'], $other)]);
        $this->assertRefused($elsewhere);

        $this->runAs($other);
        $this->login($elsewhere)->assertOk();
    }

    public function test_a_super_admin_enters_only_where_the_app_says_so(): void
    {
        $boss = $this->superAdmin();

        config(['app.super_admin_enters' => false]);
        $this->assertRefused($boss);

        config(['app.super_admin_enters' => true]);
        $this->login($boss)->assertOk();
    }

    public function test_only_who_knows_the_password_is_told(): void
    {
        $this->login($this->userWith([]), 'wrong')
            ->assertUnprocessable()
            ->assertJsonPath('errors.email', [trans('auth.failed')]);
    }

    public function test_the_mfa_code_is_not_asked_for_in_vain(): void
    {
        $user = $this->userWith([]);
        app(EnableTwoFactorAuthentication::class)($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        $this->assertRefused($user);
        $this->assertFalse(session()->has('login.id'));
    }

    public function test_losing_the_last_permission_ends_the_session(): void
    {
        $user = $this->member();
        $this->login($user)->assertOk();
        $this->getJson('/api/user')->assertOk();

        $user->portalRoles->first()->syncPermissions([]);
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/user')->assertUnauthorized();
        $this->assertGuest();

        // Not only hidden: with the permission back, they sign in again.
        Role::find($user->portalRoles->first()->id)->syncPermissions(['dashboard.view']);
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/user')->assertUnauthorized();
        $this->login($user)->assertOk();
    }
}
