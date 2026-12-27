<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;

/**
 * Two-factor sign-in (MFA). Fortify's own /user/two-factor-* routes turn it on
 * and off for the signed-in user.
 */
class TwoFactorService
{
    public function __construct(private ActivityService $activities, private DisableTwoFactorAuthentication $disable) {}

    /** @return array{enabled: bool, pending: bool} pending: the first code was not entered yet */
    public function status(User $user): array
    {
        $enabled = $user->hasEnabledTwoFactorAuthentication();

        return ['enabled' => $enabled, 'pending' => ! $enabled && $user->two_factor_secret !== null];
    }

    /** For a user who lost both their phone and their recovery codes. */
    public function turnOffFor(User $user): User
    {
        // Their own page asks for their password first; this must not be a way around it.
        if ($user->is(Auth::user())) {
            throw ValidationException::withMessages(['user' => 'Turn off your own MFA on the Password & MFA page.']);
        }

        ($this->disable)($user);

        return $user;
    }

    public function record(User $user, string $note): void
    {
        $this->activities->track($user, fn () => null, [$note]);
    }
}
