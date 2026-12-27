<?php

namespace App\Models;

use App\Contracts\RecordsActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * A set of permissions in one portal. Only Super Admin belongs to no portal.
 */
class Role extends SpatieRole implements RecordsActivity
{
    /** Has every permission in every portal without holding any (AuthServiceProvider). */
    public const SUPER_ADMIN = 'Super Admin';

    public const ADMINISTRATOR = 'Administrator';

    protected $fillable = ['name', 'guard_name', 'portal_id'];

    protected $casts = ['is_default' => 'boolean'];

    /**
     * Finds or makes a role that comes with the app. Its permissions can be
     * changed, but it is not renamed or deleted (RoleService).
     */
    public static function findOrMakeDefault(string $name, Portal $portal): self
    {
        $role = static::firstOrCreate(['name' => $name, 'portal_id' => $portal->id]);

        // Not saved on the role itself, which must still say if it is new.
        if (! $role->is_default) {
            static::whereKey($role->id)->update(['is_default' => true]);
            $role->setAttribute('is_default', true)->syncOriginal();
        }

        return $role;
    }

    public function portal(): BelongsTo
    {
        return $this->belongsTo(Portal::class);
    }

    public function activityValues(): array
    {
        return [
            'name' => $this->name,
            'portal' => $this->portal?->name,
            'permissions' => $this->permissions->pluck('name')->sort()->values()->all(),
        ];
    }

    public function activityPortals(): array
    {
        return [$this->portal?->only('id', 'name') ?? Portal::EVERY];
    }

    /** Every branch uses the same roles. */
    public function activityBranches(): array
    {
        return [];
    }

    public function isSuperAdmin(): bool
    {
        return $this->portal_id === null && $this->name === self::SUPER_ADMIN;
    }
}
