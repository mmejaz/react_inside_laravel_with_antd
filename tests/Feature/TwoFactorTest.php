<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Activitylog\Models\Activity;
use Tests\ModuleTestCase;

/** MFA with an authenticator app. */
class TwoFactorTest extends ModuleTestCase
{
    /** A user who has already set it up. */
    private function protectedUser(array $roles = [], string $email = 'me@x.test'): User
    {
        $user = $this->userWith($roles ?: [$this->role(['dashboard.view'])], ['email' => $email]);
        app(EnableTwoFactorAuthentication::class)($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        return $user->fresh();
    }

    /** What the authenticator app shows now. */
    private function code(User $user): string
    {
        return app(Google2FA::class)->getCurrentOtp(Fortify::currentEncrypter()->decrypt($user->fresh()->two_factor_secret));
    }

    private function passwordConfirmed(): static
    {
        return $this->withSession(['auth.password_confirmed_at' => time()]);
    }

    private function notes(): array
    {
        return Activity::orderBy('id')->get()->flatMap(fn (Activity $entry) => $entry->properties['notes'])->all();
    }

    private function enterPassword(): void
    {
        $this->postJson('/login', ['email' => 'me@x.test', 'password' => 'password'])
            ->assertOk()->assertJson(['two_factor' => true]);
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_turning_it_on_and_off(): void
    {
        $user = $this->member(['email' => 'me@x.test']);
        $this->actingAs($user)->passwordConfirmed();

        $this->getJson('/api/two-factor')->assertExactJson(['data' => ['enabled' => false, 'pending' => false]]);
        $this->postJson('/user/two-factor-authentication')->assertOk();
        $this->getJson('/api/two-factor')->assertExactJson(['data' => ['enabled' => false, 'pending' => true]]);
        // The name the app shows above the code.
        $this->assertStringContainsString('ABM%20College', $this->getJson('/user/two-factor-qr-code')->json('url'));

        $this->postJson('/user/confirmed-two-factor-authentication', ['code' => 'abc'])->assertJsonValidationErrorFor('code');
        $this->postJson('/user/confirmed-two-factor-authentication', ['code' => $this->code($user)])->assertOk();
        $this->getJson('/api/two-factor')->assertExactJson(['data' => ['enabled' => true, 'pending' => false]]);
        $this->getJson('/user/two-factor-recovery-codes')->assertOk()->assertJsonCount(8);

        $this->postJson('/user/two-factor-recovery-codes')->assertOk();
        $this->deleteJson('/user/two-factor-authentication')->assertOk();
        $this->getJson('/api/two-factor')->assertExactJson(['data' => ['enabled' => false, 'pending' => false]]);

        $this->assertSame(['MFA turned on', 'New MFA recovery codes made', 'MFA turned off'], $this->notes());
    }

    public function test_cancelling_the_setup_is_not_in_the_history(): void
    {
        $this->actingAs($this->member())->passwordConfirmed();

        $this->postJson('/user/two-factor-authentication')->assertOk();
        $this->deleteJson('/user/two-factor-authentication')->assertOk();

        $this->assertSame([], $this->notes());
    }

    public function test_changes_need_the_password_again(): void
    {
        $this->actingAs($this->protectedUser());

        $this->postJson('/user/two-factor-authentication')->assertStatus(423);
        $this->getJson('/user/two-factor-recovery-codes')->assertStatus(423);
        $this->getJson('/user/two-factor-secret-key')->assertStatus(423);
        $this->deleteJson('/user/two-factor-authentication')->assertStatus(423);

        $this->postJson('/user/confirm-password', ['password' => 'wrong'])->assertStatus(422);
        $this->postJson('/user/confirm-password', ['password' => 'password'])->assertCreated();
        $this->getJson('/user/two-factor-recovery-codes')->assertOk();
    }

    public function test_signing_in_needs_the_code(): void
    {
        $user = $this->protectedUser();
        $this->enterPassword();

        $this->postJson('/two-factor-challenge', ['code' => 'abc'])->assertStatus(422);
        $this->getJson('/api/user')->assertUnauthorized();

        $this->postJson('/two-factor-challenge', ['code' => $this->code($user)])->assertSuccessful();
        $this->getJson('/api/user')->assertOk();
    }

    public function test_guessing_codes_is_stopped(): void
    {
        $this->protectedUser();
        $this->enterPassword();

        foreach (range(1, 5) as $try) {
            $this->postJson('/two-factor-challenge', ['code' => 'abc'])->assertStatus(422);
        }
        $this->postJson('/two-factor-challenge', ['code' => 'abc'])->assertTooManyRequests();
    }

    public function test_a_recovery_code_works_once(): void
    {
        $code = $this->protectedUser()->recoveryCodes()[0];

        $this->enterPassword();
        $this->postJson('/two-factor-challenge', ['recovery_code' => $code])->assertSuccessful();
        $this->postJson('/logout')->assertSuccessful();
        $this->app['auth']->forgetGuards();

        $this->enterPassword();
        $this->postJson('/two-factor-challenge', ['recovery_code' => $code])->assertStatus(422);
    }

    public function test_an_admin_can_turn_it_off_for_a_user(): void
    {
        $user = $this->protectedUser();
        $url = "/api/users/{$user->id}/two-factor";

        $this->actingAs($this->userWhoCan('dashboard.view', 'users.view'))->deleteJson($url)->assertForbidden();

        $this->actingAs($this->userWhoCan('dashboard.view', 'users.view', 'users.edit'));
        $this->getJson("/api/users/{$user->id}")->assertJsonPath('data.two_factor_enabled', true);
        $this->deleteJson($url)->assertOk()->assertJsonPath('data.two_factor_enabled', false);

        $this->assertNull($user->fresh()->two_factor_secret);
        $this->assertSame(['MFA turned off'], $this->notes());
    }

    public function test_a_super_admin_can_turn_it_off_for_anyone(): void
    {
        $others = [
            $this->protectedUser(),
            $this->protectedUser([$this->administrator()], 'admin@x.test'),
            $this->protectedUser([Role::findByName(Role::SUPER_ADMIN)], 'boss@x.test'),
        ];
        $this->actingAs($this->superAdmin());

        foreach ($others as $user) {
            $this->deleteJson("/api/users/{$user->id}/two-factor")->assertOk();
            $this->assertFalse($user->fresh()->hasEnabledTwoFactorAuthentication());
        }
    }

    public function test_an_admin_cannot_do_that_to_someone_with_more_access_or_to_themself(): void
    {
        $boss = $this->protectedUser([$this->role(['users.view', 'users.edit', 'users.delete'])]);

        $this->actingAs($this->userWhoCan('users.edit'))->deleteJson("/api/users/{$boss->id}/two-factor")->assertForbidden();
        // Without their password.
        $this->actingAs($boss)->deleteJson("/api/users/{$boss->id}/two-factor")->assertStatus(422);

        $this->assertTrue($boss->fresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_weak_passwords_are_refused(): void
    {
        $this->actingAs($this->member());

        foreach (['Ab1!', 'long-pass-word-1', 'LONG-PASS-WORD-1', 'Long-pass-word', 'Longpassword1'] as $weak) {
            $this->putJson('/user/password', ['current_password' => 'password'] + $this->password($weak))
                ->assertJsonValidationErrorFor('password');
        }
    }

    public function test_the_new_password_must_be_another_one(): void
    {
        $user = $this->member();
        $this->actingAs($user);
        $this->putJson('/user/password', ['current_password' => 'password'] + $this->password())->assertOk();

        $this->putJson('/user/password', ['current_password' => $this->password()['password']] + $this->password())
            ->assertJsonValidationErrorFor('password');
    }
}
