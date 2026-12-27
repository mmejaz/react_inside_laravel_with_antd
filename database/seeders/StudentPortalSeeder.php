<?php

namespace Database\Seeders;

use App\Models\Portal;
use App\Models\Role;
use App\Services\ModuleService;
use Illuminate\Database\Seeder;

/**
 * The Student portal, with its modules and its role. Safe to run again: it never
 * changes a portal or role that exists.
 */
class StudentPortalSeeder extends Seeder
{
    /** The student project, next to this one. */
    public const PROJECT = '../abm_student';

    public function run(ModuleService $modules): void
    {
        $portal = Portal::firstOrCreate(['slug' => 'STUDENT'], [
            'name' => 'Student',
            'description' => 'The portal for the students',
            'portal_link' => app()->environment('local') ? 'http://localhost:8003' : null,
        ]);

        $folder = base_path(self::PROJECT.'/resources/js/modules');
        if (is_dir($folder)) {
            $modules->sync($portal, $folder);
        } else {
            $this->command?->warn('The student project is not next to this one. Run "php artisan modules:sync" there.');
        }

        $student = Role::findOrMakeDefault('Student', $portal);
        if ($student->wasRecentlyCreated) {
            $student->syncPermissions(['dashboard.view']);
        }
    }
}
