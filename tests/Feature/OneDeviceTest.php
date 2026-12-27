<?php

namespace Tests\Feature;

use App\Models\LoginSession;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\ModuleTestCase;

/** A user is signed in on one device at a time. */
class OneDeviceTest extends ModuleTestCase
{
    /** @var array<string, string> the session cookie of each device */
    private array $cookies = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['session.driver' => 'database']);
    }

    /** A request from one of several devices, each with its own cookie. */
    private function onDevice(string $device, string $method, string $url, array $data = []): TestResponse
    {
        // Nothing of the last request may stay, as on a real server.
        Auth::forgetGuards();
        $this->app->forgetInstance('auth.driver');
        collect(Route::getRoutes()->getRoutes())->each->flushController();
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->defaultCookies = [];

        $name = config('session.cookie');
        $response = $this->withCredentials()
            ->withCookies(isset($this->cookies[$device]) ? [$name => $this->cookies[$device]] : [])
            ->json($method, $url, $data);
        $this->cookies[$device] = $response->getCookie($name)->getValue();

        return $response;
    }

    private function login(string $device, string $email): TestResponse
    {
        return $this->onDevice($device, 'POST', '/login', ['email' => $email, 'password' => 'password'])->assertOk();
    }

    public function test_the_newest_login_ends_the_one_before(): void
    {
        $me = $this->member(['email' => 'me@x.test']);
        $this->member(['email' => 'other@x.test']);

        $this->login('office', 'me@x.test');
        $this->login('neighbour', 'other@x.test');
        $this->onDevice('office', 'GET', '/api/user')->assertOk();

        $this->login('phone', 'me@x.test');

        $this->onDevice('office', 'GET', '/api/user')->assertUnauthorized();
        $this->onDevice('phone', 'GET', '/api/user')->assertOk();
        // Still out on the next try, and nobody else is touched.
        $this->onDevice('office', 'GET', '/api/user')->assertUnauthorized();
        $this->onDevice('neighbour', 'GET', '/api/user')->assertOk();
        $this->assertSame(1, $me->loginSessions()->count());
    }

    public function test_logging_in_again_on_the_same_device_works(): void
    {
        $this->member(['email' => 'me@x.test']);

        $this->login('office', 'me@x.test');
        $this->login('phone', 'me@x.test');
        $this->onDevice('office', 'GET', '/api/user')->assertUnauthorized();
        $this->login('office', 'me@x.test');

        $this->onDevice('office', 'GET', '/api/user')->assertOk();
        $this->onDevice('phone', 'GET', '/api/user')->assertUnauthorized();
    }

    public function test_only_a_finished_login_signs_out_the_other_device(): void
    {
        $user = $this->member(['email' => 'me@x.test']);
        app(EnableTwoFactorAuthentication::class)($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        $code = fn (User $user) => app(Google2FA::class)->getCurrentOtp(Fortify::currentEncrypter()->decrypt($user->two_factor_secret));

        $this->login('office', 'me@x.test')->assertJson(['two_factor' => true]);
        $this->onDevice('office', 'POST', '/two-factor-challenge', ['code' => $code($user->fresh())])->assertNoContent();
        $this->onDevice('office', 'GET', '/api/user')->assertOk();

        // Neither a wrong password nor the right one without the code.
        $this->onDevice('thief', 'POST', '/login', ['email' => 'me@x.test', 'password' => 'wrong'])->assertUnprocessable();
        $this->login('thief', 'me@x.test')->assertJson(['two_factor' => true]);
        $this->onDevice('thief', 'POST', '/two-factor-challenge', ['code' => '000000'])->assertUnprocessable();
        $this->onDevice('office', 'GET', '/api/user')->assertOk();

        $this->travel(2)->minutes();
        $this->login('phone', 'me@x.test');
        $recovery = json_decode(Fortify::currentEncrypter()->decrypt($user->fresh()->two_factor_recovery_codes), true)[0];
        $this->onDevice('phone', 'POST', '/two-factor-challenge', ['recovery_code' => $recovery])->assertNoContent();

        $this->onDevice('phone', 'GET', '/api/user')->assertOk();
        $this->onDevice('office', 'GET', '/api/user')->assertUnauthorized();
    }

    public function test_the_app_keeps_sessions_where_they_can_be_ended(): void
    {
        $this->assertStringContainsString("env('SESSION_DRIVER', 'database')", file_get_contents(config_path('session.php')));
        $this->assertStringContainsString('SESSION_DRIVER=database', file_get_contents(base_path('.env.example')));
        $this->assertArrayNotHasKey('payload', (new LoginSession)->forceFill(['id' => 'a', 'payload' => 'b'])->toArray());
    }
}
