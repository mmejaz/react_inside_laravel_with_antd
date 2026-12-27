<?php

namespace App\Models;

use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * Named "<module>.<action>", as in "users.view". Portals that have the same
 * module share its permissions; a role still gives them in its own portal only.
 */
class Permission extends SpatiePermission
{
    protected $fillable = ['name', 'guard_name'];

    public function moduleKey(): string
    {
        return Str::before($this->name, '.');
    }

    public function action(): string
    {
        return Str::after($this->name, '.');
    }
}
