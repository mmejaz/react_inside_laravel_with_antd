<?php

namespace App\Http\Resources;

use App\Services\ActivityService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Activitylog\Models\Activity;

/**
 * @mixin Activity
 */
class ActivityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $old = ActivityService::decryptEmail($this->properties->get('old', []));
        $new = ActivityService::decryptEmail($this->properties->get('attributes', []));

        return [
            'id' => $this->id,
            'name' => $this->properties->get('name'),
            'module' => $this->log_name,
            'portals' => $this->properties->get('portals', []),
            'branches' => $this->properties->get('branches', []),
            'record_id' => $this->subject_id,
            // A deleted record can no longer be opened.
            'record_exists' => $this->subject !== null,
            'event' => $this->event,
            // Nobody is signed in when a command makes the change.
            'by' => ActivityService::decryptEmail($this->properties->get('by') ?? ['name' => 'System', 'email' => null]),
            'changes' => collect($old + $new)->keys()->map(fn (string $field) => [
                'field' => $field,
                'old' => $old[$field] ?? null,
                'new' => $new[$field] ?? null,
            ]),
            'notes' => $this->properties->get('notes', []),
            'at' => $this->created_at,
            // The history is never changed by hand.
            'can' => ['update' => false, 'delete' => false],
        ];
    }
}
