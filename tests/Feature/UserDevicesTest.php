<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\LoginSession;
use App\Models\TrustedDevice;
use App\Models\User;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Tests\ModuleTestCase;

/** The devices of a user, on the view screen of the Users page. */
class UserDevicesTest extends ModuleTestCase
{
    private const CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36';

    private function deviceOf(User $user, array $values = []): TrustedDevice
    {
        return $user->trustedDevices()->create($values + [
            'token_hash' => hash('sha256', uniqid()),
            'ip_address' => '10.0.0.5',
            'user_agent' => self::CHROME,
            'last_used_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);
    }

    public function test_the_list(): void
    {
        $user = $this->userWith([]);
        $old = $this->deviceOf($user, ['last_used_at' => now()->subDay()]);
        $new = $this->deviceOf($user);
        $this->deviceOf($user, ['expires_at' => now()->subMinute()]);
        $this->deviceOf($this->userWith([], ['email' => 'other@x.test']));
        $this->actingAs($this->superAdmin());

        $devices = $this->getJson("/api/users/{$user->id}/trusted-devices")->assertOk()
            ->assertJsonPath('data.*.id', [$new->id, $old->id])
            ->assertJsonPath('data.0.name', 'Chrome on Windows')
            ->assertJsonPath('data.0.ip_address', '10.0.0.5')
            ->assertJsonPath('data.0.is_current', false)
            ->json('data');
        // No token, not even its hash.
        $this->assertSame(['id', 'name', 'is_mobile', 'is_current', 'ip_address', 'last_used_at', 'created_at', 'expires_at'], array_keys($devices[0]));
    }

    public function test_removing_one(): void
    {
        $user = $this->userWith([]);
        $device = $this->deviceOf($user);
        $kept = $this->deviceOf($user);
        $someoneElses = $this->deviceOf($this->userWith([], ['email' => 'other@x.test']));
        $admin = $this->superAdmin();
        $this->actingAs($admin);

        $this->deleteJson("/api/users/{$user->id}/trusted-devices/{$someoneElses->id}")->assertNotFound();
        $this->deleteJson("/api/users/{$user->id}/trusted-devices/{$device->id}")->assertOk();

        $this->assertSame([$kept->id, $someoneElses->id], TrustedDevice::orderBy('id')->pluck('id')->all());
        $entry = Activity::latest('id')->first();
        $this->assertTrue($entry->subject->is($user));
        $this->assertSame(['Trusted device removed'], $entry->properties['notes']);
        $this->assertSame($admin->name, $entry->properties['by']['name']);
    }

    private function sessionOf(User $user, int $minutesAgo = 0): LoginSession
    {
        return tap((new LoginSession)->forceFill([
            'id' => Str::random(40),
            'user_id' => $user->id,
            'ip_address' => '10.0.0.7',
            'user_agent' => self::CHROME,
            'payload' => '',
            'last_activity' => now()->subMinutes($minutesAgo)->getTimestamp(),
        ]))->save();
    }

    public function test_where_the_user_is_signed_in(): void
    {
        $user = $this->userWith([]);
        $url = "/api/users/{$user->id}/session";
        $this->actingAs($this->superAdmin());

        $this->getJson($url)->assertOk()->assertExactJson(['data' => null]);
        // Longer ago than SESSION_LIFETIME: the row is there, but no longer works.
        $this->sessionOf($user, 121);
        $this->getJson($url)->assertExactJson(['data' => null]);

        $this->sessionOf($user, 5);
        // The id is not in it.
        $this->getJson($url)->assertExactJson(['data' => [
            'name' => 'Chrome on Windows',
            'is_mobile' => false,
            'is_current' => false,
            'ip_address' => '10.0.0.7',
            'last_active_at' => now()->subMinutes(5)->startOfSecond()->toJSON(),
        ]]);
    }

    public function test_an_administrator_can_sign_a_user_out(): void
    {
        $user = $this->userWith([]);
        $user->forceFill(['remember_token' => 'old'])->save();
        $other = $this->sessionOf($this->userWith([], ['email' => 'other@x.test']));
        $this->sessionOf($user);
        $trusted = $this->deviceOf($user);
        $this->actingAs($this->superAdmin());

        $this->deleteJson("/api/users/{$user->id}/session")->assertOk();

        $this->assertSame([$other->id], LoginSession::pluck('id')->all());
        $this->assertNotSame('old', $user->fresh()->remember_token);
        // That is another button.
        $this->assertModelExists($trusted);
        $this->assertSame(['Signed out by an administrator'], Activity::latest('id')->first()->properties['notes']);
    }

    public function test_nobody_signs_themself_out_here(): void
    {
        $admin = $this->superAdmin();
        $session = $this->sessionOf($admin);

        $this->actingAs($admin)->deleteJson("/api/users/{$admin->id}/session")->assertJsonValidationErrorFor('user');
        $this->assertModelExists($session);
    }

    public function test_only_for_those_who_may_edit_the_user(): void
    {
        $here = Branch::create(['name' => 'Lahore Campus', 'code' => 'LHR', 'city' => 'Lahore']);
        $there = Branch::create(['name' => 'Multan Campus', 'code' => 'MUX', 'city' => 'Multan']);
        $user = $this->userWith([], ['email' => 'student@x.test']);
        $user->branches()->attach($here);
        $url = "/api/users/{$user->id}/trusted-devices";
        $device = $this->deviceOf($user);

        $login = "/api/users/{$user->id}/session";
        $this->getJson($url)->assertUnauthorized();
        $this->getJson($login)->assertUnauthorized();

        $viewer = $this->userWhoCan('users.view');
        $viewer->branches()->attach($here);
        $this->actingAs($viewer->fresh());
        $this->getJson($url)->assertForbidden();
        $this->deleteJson("{$url}/{$device->id}")->assertForbidden();
        $this->getJson($login)->assertForbidden();
        $this->deleteJson($login)->assertForbidden();

        $editor = $this->userWhoCan('users.view', 'users.edit');
        $editor->branches()->attach($there);
        $this->flushSession()->actingAs($editor->fresh());
        $this->getJson($url)->assertForbidden();
        $this->deleteJson("{$url}/{$device->id}")->assertForbidden();
        $this->deleteJson($login)->assertForbidden();

        $editor->branches()->attach($here);
        $this->flushSession()->actingAs($editor->fresh())->getJson($url)->assertOk()->assertJsonCount(1, 'data');
    }
}
