<?php

namespace App\Listeners;

use App\Services\TwoFactorService;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

/** Fortify makes these changes itself, so its events write them in the history. */
class RecordTwoFactorChange
{
    public function __construct(private TwoFactorService $twoFactor) {}

    public function handle(TwoFactorAuthenticationConfirmed|TwoFactorAuthenticationDisabled|RecoveryCodesGenerated $event): void
    {
        // Setting it up was cancelled before the first code: it was never on.
        if ($event instanceof TwoFactorAuthenticationDisabled && ! $event->user->wasChanged('two_factor_confirmed_at')) {
            return;
        }

        $this->twoFactor->record($event->user, match (true) {
            $event instanceof TwoFactorAuthenticationConfirmed => 'MFA turned on',
            $event instanceof TwoFactorAuthenticationDisabled => 'MFA turned off',
            default => 'New MFA recovery codes made',
        });
    }
}
