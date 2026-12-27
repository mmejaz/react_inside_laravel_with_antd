<?php

namespace App\Policies;

use App\Models\User;

/** Those of other branches are never found in the first place, see BelongsToBranch. */
class TeacherPolicy
{
    public function viewAny(User $viewer): bool
    {
        return $viewer->can('teachers.view');
    }

    public function view(User $viewer): bool
    {
        return $viewer->can('teachers.view');
    }

    public function create(User $viewer): bool
    {
        return $viewer->can('teachers.add');
    }

    public function update(User $viewer): bool
    {
        return $viewer->can('teachers.edit');
    }

    public function delete(User $viewer): bool
    {
        return $viewer->can('teachers.delete');
    }
}
