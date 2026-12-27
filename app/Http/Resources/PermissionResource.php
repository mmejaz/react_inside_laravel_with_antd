<?php

namespace App\Http\Resources;

use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin Permission
 */
class PermissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'module' => $this->modules->pluck('label')->unique()->join(' / ') ?: Str::headline($this->moduleKey()),
            'portals' => $this->modules->pluck('portal.name'),
            'roles_count' => $this->whenCounted('roles'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'can' => [
                // Permissions come from the code; see modules:sync.
                'update' => false,
                'delete' => false,
            ],
        ];
    }
}
