<?php

namespace App\Http\Resources;

use App\Models\Profile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = $this->profile;

        return [
            'name' => $this->name,
            'email' => $this->email,
            'is_super_admin' => $this->isSuperAdmin(),
            'roles' => $this->portalRoles
                ->whereNotNull('portal_id')
                ->map(fn (Role $role) => "{$role->portal->name}: {$role->name}")
                ->values(),
            'created_at' => $this->created_at,
            'picture_url' => $profile?->pictureUrl(),
            ...($profile ?? new Profile)->details(),
        ];
    }
}
