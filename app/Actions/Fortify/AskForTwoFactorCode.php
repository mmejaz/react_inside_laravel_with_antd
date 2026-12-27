<?php

namespace App\Actions\Fortify;

use App\Services\TrustedDeviceService;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

/** Fortify's step that checks the password. It also knows the portals' users and the trusted devices. */
class AskForTwoFactorCode extends RedirectIfTwoFactorAuthenticatable
{
    /** @var callable the rest of the login */
    private $next;

    public function __construct(StatefulGuard $guard, LoginRateLimiter $limiter, private TrustedDeviceService $devices)
    {
        parent::__construct($guard, $limiter);
    }

    public function handle($request, $next)
    {
        $this->next = $next;

        return parent::handle($request, $next);
    }

    /** Someone without access to this portal is told so, but only after the right password. */
    protected function validateCredentials($request)
    {
        $user = parent::validateCredentials($request);

        if (! $user->mayEnterThisPortal()) {
            throw ValidationException::withMessages([
                Fortify::username() => 'Your account has no access to this portal. Ask an administrator for it.',
            ]);
        }

        return $user;
    }

    /** Fortify comes here only for a user with MFA who gave the right password. */
    protected function twoFactorChallengeResponse($request, $user)
    {
        if ($this->devices->trusts($user, $request)) {
            return ($this->next)($request);
        }

        $response = parent::twoFactorChallengeResponse($request, $user);

        return $request->wantsJson()
            ? $response->setData(['two_factor' => true, 'can_trust_device' => $this->devices->isAllowedFor($user)])
            : $response;
    }
}
