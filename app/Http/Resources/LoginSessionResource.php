<?php

namespace App\Http\Resources;

use App\Models\LoginSession;
use App\Support\BrowserName;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Without the id: with it, someone could take over the session.
 *
 * @mixin LoginSession
 */
class LoginSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'name' => BrowserName::from($this->user_agent),
            'is_mobile' => BrowserName::isMobile($this->user_agent),
            'is_current' => $this->id === $request->session()->getId(),
            'ip_address' => $this->ip_address,
            'last_active_at' => $this->last_activity,
        ];
    }
}
