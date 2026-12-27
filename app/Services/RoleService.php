<?php

namespace App\Services;

use App\Models\Portal;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class RoleService
{
    public function __construct(private ActivityService $activities) {}

    public function list(array $filters): LengthAwarePaginator
    {
        return Role::query()
            ->with(['permissions', 'portal'])
            ->withCount('users')
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->whereLike('name', "%{$search}%"))
            ->when($filters['portal_id'] ?? null, fn ($query, $portalId) => $query->where('portal_id', $portalId))
            ->orderBy('portal_id')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 10);
    }

    /** Every portal with the roles the user may give there. */
    public function assignableBy(User $user): Collection
    {
        return Portal::with(['roles' => fn ($query) => $query->with('permissions')->orderBy('name')])
            ->orderBy('name')
            ->get()
            ->map(fn (Portal $portal) => [
                'id' => $portal->id,
                'name' => $portal->name,
                'roles' => $portal->roles
                    ->filter(fn (Role $role) => $user->covers($role))
                    ->map->only('id', 'name')
                    ->values(),
            ]);
    }

    public function create(array $data): Role
    {
        return $this->save(new Role(['portal_id' => $data['portal_id']]), $data);
    }

    /** The role stays in its portal: the people who have it were given it there. */
    public function update(Role $role, array $data): Role
    {
        $this->refuseSuperAdmin($role);

        if ($role->is_default && $data['name'] !== $role->name) {
            throw ValidationException::withMessages(['name' => 'This is a default role, so its name cannot be changed.']);
        }

        return $this->save($role, $data);
    }

    public function delete(Role $role): void
    {
        $this->refuseSuperAdmin($role);

        if ($role->is_default) {
            throw ValidationException::withMessages(['role' => 'This is a default role, so it cannot be deleted.']);
        }

        if ($count = $role->users()->count()) {
            throw ValidationException::withMessages([
                'role' => "This role is given to {$count} ".str('user')->plural($count).'. Give them another role first.',
            ]);
        }

        $this->activities->track($role, fn () => $role->delete());
    }

    private function save(Role $role, array $data): Role
    {
        // The role and its permissions are saved together, or not at all.
        return $this->activities->track($role, function () use ($role, $data) {
            $role->fill(['name' => $data['name']])->save();

            return $role->syncPermissions($data['permissions'])->loadCount('users');
        });
    }

    /** Super Admin always has every permission, so there is nothing to edit. */
    private function refuseSuperAdmin(Role $role): void
    {
        if ($role->isSuperAdmin()) {
            throw ValidationException::withMessages(['role' => 'The Super Admin role cannot be changed or deleted.']);
        }
    }
}
