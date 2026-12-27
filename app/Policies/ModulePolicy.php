<?php

namespace App\Policies;

use App\Models\User;

class ModulePolicy
{
    public function viewAny(User $viewer): bool
    {
        return $viewer->can('modules.view');
    }

    public function view(User $viewer): bool
    {
        return $viewer->can('modules.view');
    }

    public function update(User $viewer): bool
    {
        return $viewer->can('modules.edit');
    }
}
