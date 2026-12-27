<?php

namespace Database\Seeders;

use App\Models\Portal;
use App\Models\Role;
use App\Services\ModuleService;
use Illuminate\Database\Seeder;

/**
 * The first roles. Safe to run again: it never changes a role that exists.
 */
class RoleSeeder extends Seeder
{
    /** They start without permissions, which are chosen on the Roles page. */
    public const WITHOUT_PERMISSIONS = ['Teacher', 'Guardian', 'Alumni', 'Accountant', 'HR Manager'];

    public function run(ModuleService $modules): void
    {
        // The roles and modules belong to this app's portal.
        $this->call(PortalSeeder::class);
        $portal = Portal::current();
        $modules->sync($portal);

        Role::firstOrCreate(['name' => Role::SUPER_ADMIN, 'portal_id' => null]);

        $administrator = Role::findOrMakeDefault(Role::ADMINISTRATOR, $portal);
        if ($administrator->wasRecentlyCreated) {
            $administrator->syncPermissions(['dashboard.view', 'users.view', 'users.add', 'users.edit']);
        }

        foreach (self::WITHOUT_PERMISSIONS as $name) {
            Role::findOrMakeDefault($name, $portal);
        }
    }
}
