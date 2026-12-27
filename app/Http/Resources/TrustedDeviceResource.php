<?php

namespace App\Http\Resources;

use App\Models\TrustedDevice;
use App\Services\TrustedDeviceService;
use App\Support\BrowserName;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TrustedDevice
 */
class TrustedDeviceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => BrowserName::from($this->user_agent),
            'is_mobile' => BrowserName::isMobile($this->user_agent),
            'is_current' => app(TrustedDeviceService::class)->isThis($this->resource, $request),
            'ip_address' => $this->ip_address,
            'last_used_at' => $this->last_used_at,
            'created_at' => $this->created_at,
            'expires_at' => $this->expires_at,
        ];
    }
}
