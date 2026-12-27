<?php

namespace App\Services;

use App\Casts\EncryptedEmail;
use App\Models\Role;
use App\Models\User;
use App\Support\CurrentBranch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserService
{
    public function __construct(
        private ActivityService $activities,
        private ProfileService $profiles,
        private CurrentBranch $branch,
    ) {}

    public function list(array $filters, User $viewer): LengthAwarePaginator
    {
        return User::query()
            ->visibleTo($viewer)
            ->with(['branches', 'portalPermissions', 'portalRoles'])
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(
                // Emails are encrypted, so only a whole one can be found.
                fn ($query) => $query->whereLike('name', "%{$search}%")->orWhere('email_hash', EncryptedEmail::hash($search))
            ))
            ->when($filters['portal_id'] ?? null, fn ($query, $portalId) => $query->whereRelation('portalRoles', 'roles.portal_id', $portalId))
            // The one in the top bar, then the one in the table's filter.
            ->when($this->branch->chosen(), fn ($query, $branchId) => $query->whereRelation('branches', 'branches.id', $branchId))
            ->when($filters['branch_id'] ?? null, fn ($query, $branchId) => $query->whereRelation('branches', 'branches.id', $branchId))
            ->latest('id')
            ->paginate($filters['per_page'] ?? 10);
    }

    public function create(array $data): User
    {
        return $this->save(new User, $data);
    }

    public function update(User $user, array $data): User
    {
        return $this->save($user, $data);
    }

    /** With the emailed link, so nobody is signed in: the user did it themself. */
    public function resetPassword(User $user, string $password): User
    {
        return $this->save($user, ['password' => $password], 'Password reset with the emailed link', $user);
    }

    public function delete(User $user): void
    {
        if ($user->is(Auth::user())) {
            throw ValidationException::withMessages(['user' => 'You cannot delete your own account.']);
        }

        // Their record says more than the login, so it is not lost with it by mistake.
        foreach (['student', 'teacher'] as $record) {
            if ($user->{$record}) {
                throw ValidationException::withMessages([
                    'user' => "This user is a {$record}. Delete them on the ".ucfirst($record).'s page.',
                ]);
            }
        }

        $picture = $user->profile?->picture;

        $this->activities->track($user, fn () => $user->delete());
        $this->profiles->deleteFile($picture);
    }

    private function save(User $user, array $data, string $passwordNote = 'Password changed', ?User $by = null): User
    {
        $profile = $this->profiles->changed($user, $data['profile'] ?? []);
        $notes = $user->exists ? array_keys(array_filter([
            $passwordNote => filled($data['password'] ?? null),
            // Not what they are: a date of birth is nobody else's business.
            'Profile details changed' => $profile !== null,
        ])) : [];

        // The user, their profile, roles and branches are saved together, or not at all.
        $this->activities->track($user, function () use ($user, $data, $profile) {
            $user->fill(Arr::only($data, ['name', 'email']));

            if (filled($data['password'] ?? null)) {
                $user->password = Hash::make($data['password']);
                // "Remember me" on other devices ends with the old password.
                $user->setRememberToken(Str::random(60));
            }

            $user->save();

            if ($profile) {
                $user->profile()->save($profile);
            }

            if (isset($data['is_super_admin']) && (bool) $data['is_super_admin'] !== $user->isSuperAdmin()) {
                $this->setSuperAdmin($user, (bool) $data['is_super_admin']);
            }

            if (isset($data['roles'])) {
                $this->setRoles($user, $data['roles']);
            }

            if (isset($data['branches'])) {
                $user->branches()->sync($data['branches']);
            }
        }, $notes, $by);

        $user->unsetRelations();

        // A new password ends the user's other sessions (AuthenticateSession), but not the one it was changed in.
        if ($user->is(Auth::user())) {
            Auth::setUser($user);
        }

        return $user;
    }

    /** Each role is given in its own portal. Super Admin has no portal and is left alone. */
    private function setRoles(User $user, array $roleIds): void
    {
        $roles = Role::whereNotNull('portal_id')->findMany($roleIds);

        $user->portalRoles()->detach($user->portalRoles()->whereNotNull('roles.portal_id')->pluck('roles.id'));
        $user->portalRoles()->attach($roles->mapWithKeys(fn (Role $role) => [
            $role->id => ['portal_id' => $role->portal_id],
        ]));
    }

    /** Super Admin is the same role in every portal, so the row's portal does not matter. */
    private function setSuperAdmin(User $user, bool $isSuperAdmin): void
    {
        $role = Role::where('name', Role::SUPER_ADMIN)->whereNull('portal_id')->sole();

        $isSuperAdmin
            ? $user->portalRoles()->attach($role, ['portal_id' => getPermissionsTeamId()])
            : $user->portalRoles()->detach($role);
    }
}
