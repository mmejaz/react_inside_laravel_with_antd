<?php

namespace App\Http\Resources;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $canUpdate = $viewer->can('update', $this->resource);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'is_super_admin' => $this->isSuperAdmin(),
            'roles' => $this->portalRoles
                ->whereNotNull('portal_id')
                ->map(fn (Role $role) => [...$role->only('id', 'name'), 'portal' => $role->portal->only('id', 'name')])
                ->values(),
            'branches' => $this->branches->map->only('id', 'name'),
            'two_factor_enabled' => $this->hasEnabledTwoFactorAuthentication(),
            // Personal, so only for those who may change it, and not in the list.
            'profile' => $this->when($canUpdate && $this->resource->relationLoaded('profile'), fn () => $this->profile?->details()),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'can' => [
                'update' => $canUpdate,
                'delete' => $this->isNot($viewer) && $viewer->can('delete', $this->resource),
            ],
        ];
    }
}
