<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ActivityService;
use App\Services\UserService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Spatie\Activitylog\Models\Activity;
use Tests\ModuleTestCase;

/** Signing in, and what users do with their own account. */
class AccountTest extends ModuleTestCase
{
    private User $me;

    protected function setUp(): void
    {
        parent::setUp();

        $this->me = $this->superAdmin(['email' => 'me@x.test']);
    }

    private function login(): void
    {
        // The factory's password.
        $this->postJson('/login', ['email' => 'me@x.test', 'password' => 'password'])->assertOk();
        $this->nextRequest()->getJson('/api/user')->assertOk();
    }

    /** Only the session is left from the last request, as in a browser. */
    private function nextRequest(): static
    {
        $this->app['auth']->forgetGuards();

        return $this;
    }

    public function test_a_wrong_password_is_refused(): void
    {
        $this->postJson('/login', ['email' => 'me@x.test', 'password' => 'wrong'])->assertStatus(422);
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_a_password_changed_elsewhere_ends_the_session(): void
    {
        $this->login();

        app(UserService::class)->update(User::find($this->me->id), ['password' => 'Other-pass-1']);

        $this->nextRequest()->getJson('/api/user')->assertUnauthorized();
    }

    public function test_my_own_password_is_not_changed_on_the_users_page(): void
    {
        $this->login();

        // There the current one is not asked for.
        $this->nextRequest()
            ->putJson("/api/users/{$this->me->id}", ['name' => 'Me', 'email' => 'me@x.test'] + $this->password())
            ->assertJsonValidationErrors(['password' => 'Change your own password on the Password & MFA page.']);

        $this->assertTrue(Hash::check('password', $this->me->fresh()->password));
    }

    public function test_changing_my_password(): void
    {
        $this->login();

        $this->nextRequest()
            ->putJson('/user/password', ['current_password' => 'wrong'] + $this->password())
            ->assertJsonValidationErrorFor('current_password');
        $this->nextRequest()
            ->putJson('/user/password', ['current_password' => 'password'] + $this->password())
            ->assertOk();

        $this->nextRequest()->getJson('/api/user')->assertOk();
        $this->assertTrue(Hash::check($this->password()['password'], $this->me->fresh()->password));
        $this->assertSame(['Password changed'], Activity::sole()->properties['notes']);
    }

    public function test_a_reset_password_is_the_users_own_change(): void
    {
        $token = Password::createToken($this->me);

        $this->postJson('/reset-password', ['token' => $token, 'email' => 'me@x.test'] + $this->password())->assertOk();

        $this->assertTrue(Hash::check($this->password()['password'], $this->me->fresh()->password));
        $entry = Activity::sole();
        $this->assertSame(['Password reset with the emailed link'], $entry->properties['notes']);
        $this->assertSame('me@x.test', ActivityService::decryptEmail($entry->properties['by'])['email']);
    }
}
