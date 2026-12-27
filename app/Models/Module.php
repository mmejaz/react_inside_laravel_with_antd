<?php

namespace App\Models;

use App\Contracts\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * A module of one portal, written by modules:sync in that portal's app. It is
 * how the role form knows which permissions belong to which portal, and what
 * the Module Lookups page shows or hides.
 */
class Module extends Model implements RecordsActivity
{
    /** The Module Lookups page itself. Nothing could be shown again without it. */
    public const LOOKUPS = 'modules';

    protected $fillable = ['portal_id', 'key', 'label', 'group', 'actions', 'sort_order', 'is_hidden'];

    protected $attributes = ['is_hidden' => false];

    /** `actions` are the permissions in its code; empty once the module left the code. */
    protected $casts = ['actions' => 'array', 'is_hidden' => 'boolean'];

    public function portal(): BelongsTo
    {
        return $this->belongsTo(Portal::class);
    }

    /** The permissions in its code: "users.view", "users.add", ... */
    public function permissionNames(): Collection
    {
        return collect($this->actions)->map(fn (string $action) => "{$this->key}.{$action}");
    }

    public function canBeHidden(): bool
    {
        return $this->key !== self::LOOKUPS;
    }

    public function activityValues(): array
    {
        return [
            'name' => $this->label,
            'menu' => $this->is_hidden ? 'Hidden' : 'Shown',
        ];
    }

    public function activityPortals(): array
    {
        return [$this->portal->only('id', 'name')];
    }

    /** Every branch uses the same modules. */
    public function activityBranches(): array
    {
        return [];
    }
}
