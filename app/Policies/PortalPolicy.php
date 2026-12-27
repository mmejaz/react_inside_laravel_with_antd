<?php

namespace App\Policies;

use App\Models\User;

class PortalPolicy
{
    public function viewAny(User $viewer): bool
    {
        return $viewer->can('portals.view');
    }

    public function view(User $viewer): bool
    {
        return $viewer->can('portals.view');
    }

    public function create(User $viewer): bool
    {
        return $viewer->can('portals.add');
    }

    public function update(User $viewer): bool
    {
        return $viewer->can('portals.edit');
    }

    public function delete(User $viewer): bool
    {
        return $viewer->can('portals.delete');
    }
}
