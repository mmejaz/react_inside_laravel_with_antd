<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\TrustedDevice;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Spatie\Activitylog\Models\Activity;
use Tests\ModuleTestCase;

/** "Trust this device for 30 days" on the screen that asks for the MFA code. */
class TrustedDevicesTest extends ModuleTestCase
{
    private function protectedUser(array $roles = [], string $email = 'me@x.test'): User
    {
        $user = $this->userWith($roles ?: [$this->role(['dashboard.view'])], ['email' => $email]);
        app(EnableTwoFactorAuthentication::class)($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        return $user->fresh();
    }

    /** A new visit: signed out, and only with the cookies given. */
    private function enterPassword(array $cookies = [], string $email = 'me@x.test', string $password = 'password'): TestResponse
    {
        $this->flushSession();
        Auth::forgetGuards();
        collect(Route::getRoutes()->getRoutes())->each->flushController();
        $this->defaultCookies = [];

        return $this->withCredentials()->withCookies($cookies)->postJson('/login', ['email' => $email, 'password' => $password]);
    }

    private function enterCode(User $user, array $values = ['trust_device' => true]): TestResponse
    {
        return $this->postJson('/two-factor-challenge', ['recovery_code' => $user->fresh()->recoveryCodes()[0]] + $values)->assertNoContent();
    }

    /** @return array<string, string> the cookie of a browser that is now trusted */
    private function trustedBrowser(User $user): array
    {
        $this->enterPassword()->assertExactJson(['two_factor' => true, 'can_trust_device' => true]);
        $name = "trusted_device_{$user->id}";
        $cookie = $this->enterCode($user)->getCookie($name);
        $this->assertTrue($cookie->isHttpOnly());

        return [$name => $cookie->getValue()];
    }

    private function assertAsksForCode(array $cookies, string $password = 'password'): void
    {
        $this->enterPassword($cookies, password: $password)->assertOk()->assertJson(['two_factor' => true]);
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_a_trusted_device_needs_only_the_password_for_30_days(): void
    {
        $user = $this->protectedUser();
        $browser = $this->trustedBrowser($user);

        $this->travel(29)->days();
        $this->enterPassword($browser)->assertOk()->assertJson(['two_factor' => false]);
        $this->getJson('/api/user')->assertOk()->assertJsonPath('id', $user->id);
        $this->enterPassword($browser, password: 'wrong')->assertUnprocessable();
        // Any other device.
        $this->assertAsksForCode([]);
        $this->assertAsksForCode(["trusted_device_{$user->id}" => str_repeat('a', 64)]);

        // Signing in did not make it longer.
        $this->travel(2)->days();
        $this->assertAsksForCode($browser);
    }

    public function test_it_is_only_for_who_ticked_the_box(): void
    {
        $user = $this->protectedUser();
        $this->enterPassword();
        $this->enterCode($user, [])->assertCookieMissing("trusted_device_{$user->id}");
        $this->enterPassword();
        $this->postJson('/two-factor-challenge', ['code' => 'abc', 'trust_device' => true])->assertUnprocessable();

        $this->assertSame(0, TrustedDevice::count());
    }

    public function test_one_users_trust_is_not_anothers(): void
    {
        $token = array_values($this->trustedBrowser($this->protectedUser()))[0];
        $other = $this->protectedUser([], 'other@x.test');

        $this->enterPassword(["trusted_device_{$other->id}" => $token], 'other@x.test')->assertJson(['two_factor' => true]);
    }

    public function test_a_new_password_ends_it(): void
    {
        $user = $this->protectedUser();
        $browser = $this->trustedBrowser($user);

        $this->actingAs($user->fresh())->putJson('/user/password', ['current_password' => 'password'] + $this->password())->assertOk();

        $this->assertAsksForCode($browser, $this->password()['password']);
        $this->assertSame(0, TrustedDevice::count());
    }

    public function test_mfa_set_up_again_ends_it(): void
    {
        $user = $this->protectedUser();
        $browser = $this->trustedBrowser($user);

        // The user and an admin both turn it off with this.
        app(DisableTwoFactorAuthentication::class)($user->fresh());
        $this->assertSame(0, TrustedDevice::count());

        app(EnableTwoFactorAuthentication::class)($user->fresh());
        $user->fresh()->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->assertAsksForCode($browser);
    }

    public function test_a_super_admin_is_always_asked(): void
    {
        config(['app.super_admin_enters' => true]);
        $boss = $this->protectedUser([Role::findByName(Role::SUPER_ADMIN)]);
        $this->enterPassword()->assertExactJson(['two_factor' => true, 'can_trust_device' => false]);
        $this->enterCode($boss)->assertCookieMissing("trusted_device_{$boss->id}");
        $this->assertSame(0, TrustedDevice::count());

        // Someone who becomes one later, too.
        $user = $this->protectedUser([], 'other@x.test');
        $this->enterPassword(email: 'other@x.test');
        $token = $this->enterCode($user)->getCookie("trusted_device_{$user->id}")->getValue();
        $user->portalRoles()->attach(Role::findByName(Role::SUPER_ADMIN), ['portal_id' => getPermissionsTeamId()]);
        $this->enterPassword(["trusted_device_{$user->id}" => $token], 'other@x.test')->assertJson(['two_factor' => true]);
    }

    public function test_ticking_again_in_the_same_browser_does_not_list_it_twice(): void
    {
        config(['app.super_admin_enters' => true]);
        $user = $this->protectedUser();
        $browser = $this->trustedBrowser($user);
        $user->portalRoles()->attach(Role::findByName(Role::SUPER_ADMIN), ['portal_id' => getPermissionsTeamId()]);
        $this->enterPassword($browser);
        $user->portalRoles()->detach();
        $this->enterCode($user);

        $this->assertSame(1, TrustedDevice::count());
    }

    public function test_it_is_in_the_history_but_the_token_is_kept_nowhere(): void
    {
        $token = array_values($this->trustedBrowser($this->protectedUser()))[0];

        $entry = Activity::latest('id')->first();
        $this->assertSame(['Device trusted for 30 days'], $entry->properties['notes']);
        $this->assertStringNotContainsString($token, Activity::all()->toJson());
        $this->assertDatabaseMissing('trusted_devices', ['token_hash' => $token]);
    }
}
