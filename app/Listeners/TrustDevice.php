<?php

namespace App\Listeners;

use App\Services\TrustedDeviceService;
use Illuminate\Http\Request;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;

/** The code was right, and the user ticked "Trust this device". */
class TrustDevice
{
    public function __construct(private TrustedDeviceService $devices, private Request $request) {}

    public function handle(ValidTwoFactorAuthenticationCodeProvided $event): void
    {
        if ($this->request->boolean('trust_device')) {
            $this->devices->trust($event->user, $this->request);
        }
    }
}
