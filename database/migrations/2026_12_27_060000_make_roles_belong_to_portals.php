<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Turns on Spatie's teams, where a team is a portal. A new database already
 * gets the portal_id columns from create_permission_tables; one made before
 * that has them added here, and its roles become roles of this app's portal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portal_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->string('label');
            $table->string('group');
            $table->json('actions');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['portal_id', 'key']);
        });

        if (! Schema::hasColumn('roles', 'portal_id')) {
            $this->addPortals();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('modules');
    }

    private function addPortals(): void
    {
        $portalId = DB::table('portals')->where('slug', config('app.portal_slug'))->value('id');

        throw_if(
            ! $portalId && DB::table('roles')->exists(),
            'Run `php artisan db:seed --class=PortalSeeder` first: the roles you have need a portal to belong to.',
        );

        Schema::table('roles', function (Blueprint $table) {
            $table->unsignedBigInteger('portal_id')->nullable()->after('id')->index('roles_team_foreign_key_index');
            $table->dropUnique(['name', 'guard_name']);
            $table->unique(['portal_id', 'name', 'guard_name']);
        });

        DB::table('roles')->where('name', '!=', Role::SUPER_ADMIN)->update(['portal_id' => $portalId]);

        $this->rebuildPivot('model_has_roles', 'role_id', 'roles', 'role', $portalId);
        $this->rebuildPivot('model_has_permissions', 'permission_id', 'permissions', 'permission', $portalId);
    }

    /** The portal joins the primary key, so the table is made again with the same rows. */
    private function rebuildPivot(string $name, string $key, string $references, string $short, ?int $portalId): void
    {
        $rows = DB::table($name)->get()->map(fn ($row) => (array) $row + ['portal_id' => $portalId]);

        Schema::drop($name);
        Schema::create($name, function (Blueprint $table) use ($name, $key, $references, $short) {
            $table->foreignId($key)->constrained($references)->cascadeOnDelete();
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->unsignedBigInteger('portal_id')->index("{$name}_team_foreign_key_index");
            $table->index(['model_id', 'model_type'], "{$name}_model_id_model_type_index");
            $table->primary(['portal_id', $key, 'model_id', 'model_type'], "{$name}_{$short}_model_type_primary");
        });

        $rows->chunk(500)->each(fn ($chunk) => DB::table($name)->insert($chunk->values()->all()));
    }
};
