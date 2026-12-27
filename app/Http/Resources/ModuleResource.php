<?php

namespace App\Http\Resources;

use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Module
 */
class ModuleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->label,
            'key' => $this->key,
            'portal' => $this->portal->name,
            'group' => $this->group,
            'permissions' => $this->permissionNames(),
            'is_hidden' => $this->is_hidden,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'can' => [
                // The rest of a module comes from the code; see modules:sync.
                'update' => false,
                'delete' => false,
                'hide' => $this->canBeHidden() && $request->user()->can('update', $this->resource),
            ],
        ];
    }
}
