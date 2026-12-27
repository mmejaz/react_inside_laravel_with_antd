<?php

namespace App\Support;

use App\Models\Portal;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Contracts\PermissionsTeamResolver;

/**
 * The Spatie "team" is a portal. Unless another one is set, it is the portal
 * this app runs as (PORTAL_SLUG), in requests, commands and queued jobs alike.
 */
class PortalTeamResolver implements PermissionsTeamResolver
{
    private int|string|null $portalId = null;

    public function getPermissionsTeamId(): int|string|null
    {
        return $this->portalId ??= Portal::current()?->id;
    }

    public function setPermissionsTeamId(int|string|Model|null $id): void
    {
        $this->portalId = $id instanceof Model ? $id->getKey() : $id;
    }
}
