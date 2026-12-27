<?php

namespace App\Services;

use App\Models\TrustedDevice;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * "Trust this device for 30 days": there the password is enough, without the
 * MFA code. A new password or MFA set up again ends it everywhere, see User::booted().
 */
class TrustedDeviceService
{
    public function __construct(private ActivityService $activities) {}

    /** A Super Admin can do everything, so the code is always asked for. */
    public function isAllowedFor(User $user): bool
    {
        return ! $user->isSuperAdmin();
    }

    /** @return Collection<int, TrustedDevice> those that still count, the last used first */
    public function list(User $user): Collection
    {
        return $user->trustedDevices()->where('expires_at', '>', now())->latest('last_used_at')->latest('id')->get();
    }

    /** Whether the user may sign in here without the code. Asked after the right password, so it counts as a use. */
    public function trusts(User $user, Request $request): bool
    {
        if (! $this->isAllowedFor($user)) {
            return false;
        }

        $device = $this->list($user)->first(fn (TrustedDevice $device) => $this->isThis($device, $request));
        $device?->update($this->seenNow($request));

        return $device !== null;
    }

    /** Whether the request comes from this device. */
    public function isThis(TrustedDevice $device, Request $request): bool
    {
        $token = $request->cookie($this->cookieFor($device->user_id));

        return is_string($token) && hash_equals($device->token_hash, $this->hash($token));
    }

    /** Only after the right code. The browser gets the token as a cookie. */
    public function trust(User $user, Request $request): void
    {
        if (! $this->isAllowedFor($user)) {
            return;
        }

        $token = Str::random(64);

        DB::transaction(function () use ($user, $request, $token) {
            // The expired ones, and this browser's own if it was trusted before.
            $user->trustedDevices()->where('expires_at', '<=', now())->delete();
            $this->list($user)->filter(fn (TrustedDevice $device) => $this->isThis($device, $request))->each->delete();
            $user->trustedDevices()->create([
                'token_hash' => $this->hash($token),
                'expires_at' => now()->addDays(TrustedDevice::DAYS),
                ...$this->seenNow($request),
            ]);
            $this->activities->track($user, fn () => null, ['Device trusted for '.TrustedDevice::DAYS.' days'], $user);
        });

        Cookie::queue($this->cookieFor($user->id), $token, TrustedDevice::DAYS * 24 * 60);
    }

    /** Only one of this user's. */
    public function remove(User $user, int $id): void
    {
        $device = $user->trustedDevices()->findOrFail($id);

        $this->activities->track($user, fn () => $device->delete(), ['Trusted device removed']);
    }

    private function seenNow(Request $request): array
    {
        return [
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'last_used_at' => now(),
        ];
    }

    /** One for each user, as several may use the same browser. */
    private function cookieFor(int $userId): string
    {
        return "trusted_device_{$userId}";
    }

    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
