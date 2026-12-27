<?php

namespace App\Services;

use App\Models\Module;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PermissionService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $modules = Module::with('portal')->get()->groupBy('key');

        return Permission::query()
            ->withCount('roles')
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->whereLike('name', "%{$search}%"))
            ->when($filters['portal_id'] ?? null, fn ($query, $portalId) => $query->whereIn('name', $this->namesFor($portalId)))
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 10)
            // The portals' modules this permission belongs to.
            ->through(fn (Permission $permission) => $permission->setRelation(
                'modules',
                $modules->get($permission->moduleKey(), collect()),
            ));
    }

    /** A portal's modules with the permissions each has now, and those the viewer may give. */
    public function byModule(int $portalId, User $viewer): Collection
    {
        $names = $this->namesByModule();
        $held = $viewer->permissionNames($portalId);

        return Module::where('portal_id', $portalId)->orderBy('sort_order')->get()
            ->map(fn (Module $module) => [
                ...$module->only('key', 'label', 'group'),
                'permissions' => $permissions = $names->get($module->key, collect()),
                'can_give' => $permissions->intersect($held)->values(),
            ]);
    }

    /** Every permission name of a portal's modules. */
    public function namesFor(int $portalId): Collection
    {
        return $this->namesByModule()
            ->only(Module::where('portal_id', $portalId)->pluck('key'))
            ->flatten();
    }

    /** The portals' modules the permission belongs to, which are not a database relation. */
    public function withModules(Permission $permission): Permission
    {
        return $permission->setRelation(
            'modules',
            Module::with('portal')->where('key', $permission->moduleKey())->get(),
        );
    }

    /** @return Collection<string, Collection<int, string>> */
    private function namesByModule(): Collection
    {
        return Permission::orderBy('id')->get(['id', 'name'])
            ->groupBy(fn (Permission $permission) => $permission->moduleKey())
            ->map->pluck('name');
    }
}
