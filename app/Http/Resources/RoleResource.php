<?php

namespace App\Http\Resources;

use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Role
 */
class RoleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'portal' => $this->portal?->only('id', 'name'),
            'is_super_admin' => $this->isSuperAdmin(),
            'is_default' => (bool) $this->is_default,
            'permissions' => $this->permissions->pluck('name'),
            'users_count' => $this->whenCounted('users'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'can' => [
                'update' => ! $this->isSuperAdmin() && $viewer->can('update', $this->resource),
                'delete' => ! $this->isSuperAdmin() && ! $this->is_default && $viewer->can('delete', $this->resource),
            ],
        ];
    }
}
