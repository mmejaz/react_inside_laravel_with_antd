<?php

namespace Database\Seeders;

use App\Models\Portal;
use Illuminate\Database\Seeder;

/**
 * The portal this app runs as. Safe to run again: it never changes one that exists.
 */
class PortalSeeder extends Seeder
{
    public function run(): void
    {
        Portal::firstOrCreate(
            ['slug' => config('app.portal_slug')],
            ['name' => 'Admin App', 'description' => 'The main college application'],
        );
    }
}
