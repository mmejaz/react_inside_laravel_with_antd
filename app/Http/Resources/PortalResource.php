<?php

namespace App\Http\Resources;

use App\Models\Portal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Portal
 */
class PortalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $canUpdate = $viewer->can('update', $this->resource);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'portal_link' => $this->portal_link,
            'description' => $this->description,
            'status' => $this->status,
            'is_down' => $this->is_down,
            'is_this_app' => $this->isThisApp(),
            'maintenance_message' => $this->maintenance_message,
            'down_at' => $this->down_at,
            'up_at' => $this->up_at,
            // The key opens a closed portal, so only those who may close it see it.
            $this->mergeWhen($canUpdate, fn () => [
                'maintenance_secret_key' => $this->maintenance_secret_key,
                'bypass_link' => $this->bypassLink(),
            ]),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'can' => [
                'update' => $canUpdate,
                'delete' => ! $this->isThisApp() && $viewer->can('delete', $this->resource),
            ],
        ];
    }
}
