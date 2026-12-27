<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Everything both apps need to start, so `php artisan migrate:fresh --seed` is
 * enough. The student project has no seeders or migrations of its own.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            StudentPortalSeeder::class,
        ]);

        // Logins and branches to work with, never on a live site.
        if (app()->environment('local')) {
            $this->call([
                DevUserSeeder::class,
                DevBranchSeeder::class,
                DevPeopleSeeder::class,
            ]);
        }
    }
}
