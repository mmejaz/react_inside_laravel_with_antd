<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /** Also signs out who may no longer enter this portal, such as after losing their role. */
    protected function authenticate($request, array $guards): void
    {
        parent::authenticate($request, $guards);

        if (! $request->user()->mayEnterThisPortal()) {
            $this->auth->guard()->logoutCurrentDevice();
            $request->session()->invalidate();

            $this->unauthenticated($request, $guards);
        }
    }

    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        return $request->expectsJson() ? null : route('login');
    }
}
