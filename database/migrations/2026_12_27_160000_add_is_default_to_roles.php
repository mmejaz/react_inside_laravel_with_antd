<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Marks the roles that come with an app: they are not renamed or deleted. */
return new class extends Migration
{
    /** The ones that were made before this, by the slug of their portal. RoleSeeder marks new ones. */
    private const EXISTING = [
        'ABM' => ['Administrator', 'Teacher', 'Guardian', 'Alumni', 'Accountant', 'HR Manager'],
        'STUDENT' => ['Student'],
    ];

    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->boolean('is_default')->default(false)->after('guard_name');
        });

        foreach (self::EXISTING as $slug => $names) {
            DB::table('roles')
                ->where('portal_id', DB::table('portals')->where('slug', $slug)->value('id') ?? 0)
                ->whereIn('name', $names)
                ->update(['is_default' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('is_default');
        });
    }
};
