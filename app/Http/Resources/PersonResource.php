<?php

namespace App\Http\Resources;

use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What students and teachers have in common.
 *
 * @mixin Student|Teacher
 */
abstract class PersonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $canUpdate = $viewer->can('update', $this->resource);

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'name' => $this->user->name,
            'email' => $this->user->email,
            'branch' => $this->branch->only('id', 'name'),
            'status' => $this->status,
            // Personal, so only for those who may change it, and not in the list.
            'profile' => $this->when($canUpdate && $this->user->relationLoaded('profile'), fn () => $this->user->profile?->details()),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'can' => [
                'update' => $canUpdate,
                'delete' => $viewer->isNot($this->user) && $viewer->can('delete', $this->resource),
            ],
        ];
    }
}
