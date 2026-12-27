<?php

namespace App\Policies;

use App\Models\User;

class PermissionPolicy
{
    public function viewAny(User $viewer): bool
    {
        return $viewer->can('permissions.view');
    }

    public function view(User $viewer): bool
    {
        return $viewer->can('permissions.view');
    }
}
