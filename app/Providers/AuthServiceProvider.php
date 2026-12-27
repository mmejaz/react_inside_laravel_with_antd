<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Super Admin may do everything, in every portal.
        Gate::before(fn (User $user) => $user->isSuperAdmin() ?: null);

        Gate::define('assign-roles', fn (User $user) => $user->canAny(['users.add', 'users.edit']));
        Gate::define('list-portals', fn (User $user) => $user->canAny(['users.view', 'roles.view', 'permissions.view', 'activity-logs.view', 'modules.view']));
        Gate::define('list-branches', fn (User $user) => $user->canAny(['users.view', 'users.add', 'users.edit', 'activity-logs.view', 'students.view', 'teachers.view']));
        Gate::define('list-modules', fn (User $user) => $user->canAny(['roles.add', 'roles.edit']));
    }
}
