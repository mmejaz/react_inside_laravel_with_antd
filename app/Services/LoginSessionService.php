<?php

namespace App\Services;

use App\Models\LoginSession;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** A user is signed in on one device at a time, in all portals together. */
class LoginSessionService
{
    public function __construct(private ActivityService $activities) {}

    /** Where the user is signed in now. Laravel leaves expired sessions in the table for a while. */
    public function current(User $user): ?LoginSession
    {
        return $user->loginSessions()
            ->where('last_activity', '>', now()->subMinutes((int) config('session.lifetime'))->getTimestamp())
            ->latest('last_activity')
            ->first();
    }

    /**
     * Signs the user out everywhere. During a login the new session is not in the
     * table yet, so it is the only one that stays.
     */
    public function endAll(User $user): void
    {
        $user->loginSessions()->delete();
    }

    /** By an administrator. The user can sign in again. */
    public function signOut(User $user): void
    {
        if ($user->is(Auth::user())) {
            throw ValidationException::withMessages(['user' => 'Use Log out in the top bar for your own account.']);
        }

        $this->activities->track($user, function () use ($user) {
            $this->endAll($user);
            // A "remember me" cookie would sign them in again.
            $user->setRememberToken(Str::random(60));
            $user->save();
        }, ['Signed out by an administrator']);
    }
}
