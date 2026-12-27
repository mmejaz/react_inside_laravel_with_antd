<?php

namespace App\Services;

use App\Models\Module;
use App\Models\Permission;
use App\Models\Portal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * The modules of this app. Each has a resources/js/modules/<name>/module.json,
 * which the React app reads too (config/modules.js), so a module's page, menu
 * entry and permissions are written once.
 */
class ModuleService
{
    private ?Collection $modules = null;

    /** Every module.json in menu order, by the module's key. */
    public function all(): Collection
    {
        return $this->modules ??= $this->in(resource_path('js/modules'));
    }

    private function in(string $folder): Collection
    {
        return collect(File::glob("{$folder}/*/module.json"))
            ->map(fn (string $path) => File::json($path, JSON_THROW_ON_ERROR))
            ->sortBy('menu.order')
            ->keyBy('key');
    }

    /** Every permission name in the code: "users.view", "users.add", ... */
    public function permissionNames(): Collection
    {
        return $this->permissionsOf($this->all());
    }

    private function permissionsOf(Collection $modules): Collection
    {
        return $modules
            ->flatMap(fn (array $module) => array_map(
                fn (string $action) => "{$module['key']}.{$action}",
                $module['permissions'],
            ))
            ->values();
    }

    /** @return Collection<int, string> the keys of the modules hidden in the portal, see ModuleLookupService */
    public function hiddenIn(int $portalId): Collection
    {
        return Module::where('portal_id', $portalId)->where('is_hidden', true)->pluck('key');
    }

    /**
     * Writes this app's modules under its portal and makes the permissions match
     * the code. One that left the code stays while a role or user still has it.
     * Other portals' modules are not touched.
     *
     * @param  string|null  $folder  the modules folder of another portal's app
     * @return array{added: Collection<int, string>, removed: Collection<int, string>}
     */
    public function sync(Portal $portal, ?string $folder = null): array
    {
        $modules = $folder ? $this->in($folder) : $this->all();

        return DB::transaction(function () use ($portal, $modules) {
            $missing = $this->permissionsOf($modules)->diff(Permission::pluck('name'))->values();
            $missing->each(fn (string $name) => Permission::create(['name' => $name]));

            $modules->each(fn (array $module) => Module::updateOrCreate(
                ['portal_id' => $portal->id, 'key' => $module['key']],
                [
                    'label' => $module['label'],
                    'group' => $module['menu']['group'],
                    'actions' => $module['permissions'],
                    'sort_order' => $module['menu']['order'],
                ],
            ));

            Module::where('portal_id', $portal->id)
                ->whereNotIn('key', $modules->keys())
                ->get()
                ->each->update(['actions' => []]);

            return ['added' => $missing, 'removed' => $this->removeUnused()];
        });
    }

    /** Deletes the permissions that no portal's code, role or user has. */
    private function removeUnused(): Collection
    {
        $inCode = Module::all()->flatMap(fn (Module $module) => $module->permissionNames());

        return Permission::whereNotIn('name', $inCode)
            ->doesntHave('roles')
            ->doesntHave('users')
            ->get()
            ->each->delete()
            ->pluck('name');
    }
}
