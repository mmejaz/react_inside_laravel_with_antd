<?php

namespace App\Providers;

use App\Listeners\EndOtherSessions;
use App\Listeners\RecordTwoFactorChange;
use App\Listeners\TrustDevice;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        Login::class => [EndOtherSessions::class],
        ValidTwoFactorAuthenticationCodeProvided::class => [TrustDevice::class],
        TwoFactorAuthenticationConfirmed::class => [RecordTwoFactorChange::class],
        TwoFactorAuthenticationDisabled::class => [RecordTwoFactorChange::class],
        RecoveryCodesGenerated::class => [RecordTwoFactorChange::class],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
