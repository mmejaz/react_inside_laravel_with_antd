<?php

namespace App\Listeners;

use App\Services\LoginSessionService;
use Illuminate\Auth\Events\Login;

/** The newest login wins. The event comes after the MFA code, so a password alone signs nobody out. */
class EndOtherSessions
{
    public function __construct(private LoginSessionService $sessions) {}

    public function handle(Login $event): void
    {
        $this->sessions->endAll($event->user);
    }
}
