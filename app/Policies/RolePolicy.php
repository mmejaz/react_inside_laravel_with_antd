<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $viewer): bool
    {
        return $viewer->can('roles.view');
    }

    public function view(User $viewer): bool
    {
        return $viewer->can('roles.view');
    }

    public function create(User $viewer): bool
    {
        return $viewer->can('roles.add');
    }

    public function update(User $viewer, Role $role): bool
    {
        return $viewer->can('roles.edit') && $viewer->covers($role);
    }

    public function delete(User $viewer, Role $role): bool
    {
        return $viewer->can('roles.delete') && $viewer->covers($role);
    }
}
