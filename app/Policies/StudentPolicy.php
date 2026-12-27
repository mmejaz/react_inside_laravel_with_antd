<?php

namespace App\Policies;

use App\Models\User;

/** Those of other branches are never found in the first place, see BelongsToBranch. */
class StudentPolicy
{
    public function viewAny(User $viewer): bool
    {
        return $viewer->can('students.view');
    }

    public function view(User $viewer): bool
    {
        return $viewer->can('students.view');
    }

    public function create(User $viewer): bool
    {
        return $viewer->can('students.add');
    }

    public function update(User $viewer): bool
    {
        return $viewer->can('students.edit');
    }

    public function delete(User $viewer): bool
    {
        return $viewer->can('students.delete');
    }
}
