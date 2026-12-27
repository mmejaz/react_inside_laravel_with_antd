<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Module;
use App\Models\Portal;
use App\Models\Role;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DevBranchSeeder;
use Database\Seeders\StudentPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** What `php artisan migrate:fresh --seed` leaves in the database, for both apps. */
class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_live_site_gets_the_portals_and_roles_but_no_user(): void
    {
        $this->seed();

        $this->assertSame(['ABM', 'STUDENT'], Portal::orderBy('slug')->pluck('slug')->all());
        $this->assertSame(0, User::count());
        $this->assertSame(0, Branch::count());

        $student = Role::firstWhere('name', 'Student');
        $this->assertSame('STUDENT', $student->portal->slug);
        $this->assertTrue($student->is_default);
        $this->assertSame(['dashboard.view'], $student->permissions->pluck('name')->all());
    }

    public function test_the_student_project_gives_its_own_modules(): void
    {
        $folder = base_path(StudentPortalSeeder::PROJECT.'/resources/js/modules');
        if (! is_dir($folder)) {
            $this->markTestSkipped('The student project is not next to this one.');
        }
        $this->seed();

        $keys = fn (string $slug) => Module::whereRelation('portal', 'slug', $slug)->pluck('key');
        $this->assertCount(count(glob("{$folder}/*/module.json")), $keys('STUDENT'));
        $this->assertContains('users', $keys('ABM'));
        $this->assertNotContains('users', $keys('STUDENT'));
    }

    public function test_a_local_computer_also_gets_logins_and_branches_once(): void
    {
        $this->app['env'] = 'local';
        $this->seed();
        $roles = Role::count();
        $this->seed();

        // The Super Admin, two students and two teachers.
        $this->assertSame(5, User::count());
        $this->assertTrue(User::first()->isSuperAdmin());
        $this->assertSame(['LHR-2026-0001', 'MUX-2026-0001'], Student::orderBy('id')->pluck('admission_no')->all());
        $this->assertSame(['LHR-T-0001', 'MUX-T-0001'], Teacher::orderBy('id')->pluck('employee_no')->all());
        $this->assertSame(['Student'], Student::first()->user->portalRoles->pluck('name')->all());
        $this->assertSame(['Teacher'], Teacher::first()->user->portalRoles->pluck('name')->all());
        $this->assertCount(count(DevBranchSeeder::BRANCHES), Branch::all());
        $this->assertSame(2, Portal::count());
        $this->assertSame($roles, Role::count());
    }
}
