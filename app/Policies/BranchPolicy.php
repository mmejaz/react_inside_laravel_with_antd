<?php

namespace App\Policies;

use App\Models\User;

class BranchPolicy
{
    public function viewAny(User $viewer): bool
    {
        return $viewer->can('branches.view');
    }

    public function view(User $viewer): bool
    {
        return $viewer->can('branches.view');
    }

    public function create(User $viewer): bool
    {
        return $viewer->can('branches.add');
    }

    public function update(User $viewer): bool
    {
        return $viewer->can('branches.edit');
    }

    public function delete(User $viewer): bool
    {
        return $viewer->can('branches.delete');
    }
}
