<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $viewer): bool
    {
        return $viewer->can('users.view');
    }

    public function view(User $viewer, User $user): bool
    {
        return $viewer->can('users.view') && $viewer->sees($user);
    }

    public function create(User $viewer): bool
    {
        return $viewer->can('users.add');
    }

    // Changing a user's password opens their account, so it needs at least their access.
    public function update(User $viewer, User $user): bool
    {
        return $viewer->can('users.edit') && $viewer->covers($user);
    }

    public function delete(User $viewer, User $user): bool
    {
        return $viewer->can('users.delete') && $viewer->covers($user);
    }
}
