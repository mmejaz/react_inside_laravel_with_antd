<?php

namespace App\Services;

use App\Casts\EncryptedEmail;
use App\Models\Branch;
use App\Models\Role;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * What students and teachers have in common. Each is a user with a login, one
 * role and a profile, and a record of their own in a branch. All of it is saved
 * together, or nothing is.
 */
abstract class PersonService
{
    public function __construct(
        private ActivityService $activities,
        private UserService $users,
        private ProfileService $profiles,
    ) {}

    abstract protected function newPerson(): Student|Teacher;

    /** What comes before the counter in a new number, such as "LHR-2026-". */
    abstract protected function numberPrefix(Branch $branch, array $data): string;

    /** Only of the branches the viewer may see, see BelongsToBranch. */
    public function list(array $filters): LengthAwarePaginator
    {
        $person = $this->newPerson();

        return $person->newQuery()
            ->with(['branch', 'user'])
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(
                fn ($query) => $query
                    ->whereLike($person::NUMBER, "%{$search}%")
                    // Emails are encrypted, so only a whole one can be found.
                    ->orWhereHas('user', fn ($query) => $query->where(
                        fn ($query) => $query->whereLike('name', "%{$search}%")->orWhere('email_hash', EncryptedEmail::hash($search))
                    ))
            ))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['branch_id'] ?? null, fn ($query, $branchId) => $query->where('branch_id', $branchId))
            ->latest('id')
            ->paginate($filters['per_page'] ?? 10);
    }

    protected function add(array $data): Student|Teacher
    {
        $person = $this->newPerson();
        $role = $this->roleOf($person);

        $this->activities->track($person, function () use ($person, $role, $data) {
            $user = $this->users->create([
                ...Arr::only($data, ['name', 'email', 'password', 'profile']),
                'roles' => [$role->id],
                'branches' => [$data['branch_id']],
            ]);

            $person->user()->associate($user);
            $person->fill([
                ...$this->ownFields($person, $data),
                $person::NUMBER => $data[$person::NUMBER] ?? $this->nextNumber($person, $data),
            ])->save();
        });

        return $this->reload($person);
    }

    /** Their email and password are changed only on the Users page: they open the account. */
    protected function change(Student|Teacher $person, array $data): Student|Teacher
    {
        $user = $person->user;
        $notes = $this->profiles->changed($user, $data['profile']) ? ['Profile details changed'] : [];
        $oldBranch = $person->branch_id;

        $this->activities->track($person, function () use ($person, $user, $data, $oldBranch) {
            $this->users->update($user, [
                ...Arr::only($data, ['name', 'profile']),
                // They take their login to the new branch, and keep any other branch they were given.
                'branches' => $user->branches->pluck('id')
                    ->reject($oldBranch)
                    ->push((int) $data['branch_id'])
                    ->unique()->all(),
            ]);

            $person->fill($this->ownFields($person, $data))->save();
        }, $notes);

        return $this->reload($person);
    }

    /** The login goes too, unless the person has another role to use it for. */
    protected function remove(Student|Teacher $person): void
    {
        $user = $person->user;
        $otherRoles = $user->portalRoles->where('id', '!=', $this->roleOf($person)->id);

        if ($user->is(Auth::user())) {
            throw ValidationException::withMessages(['person' => 'You cannot delete your own record.']);
        }

        $this->activities->track($person, function () use ($person, $user, $otherRoles) {
            $person->delete();

            $otherRoles->isEmpty()
                ? $this->users->delete($user)
                : $this->users->update($user, ['roles' => $otherRoles->whereNotNull('portal_id')->pluck('id')->all()]);
        });
    }

    /** Without what goes to the user and the profile. Seeders turn $fillable off, so it is not enough. */
    private function ownFields(Student|Teacher $person, array $data): array
    {
        return Arr::only($data, $person->getFillable());
    }

    /** Comes with the app (see the seeders), and is neither renamed nor deleted. */
    private function roleOf(Student|Teacher $person): Role
    {
        return Role::firstWhere(['name' => $person::ROLE, 'is_default' => true])
            ?? throw ValidationException::withMessages([
                'name' => 'The '.$person::ROLE.' role is missing. Run "php artisan db:seed" first.',
            ]);
    }

    /** The highest number of the branch and one more: "LHR-2026-0042". */
    private function nextNumber(Student|Teacher $person, array $data): string
    {
        // Two people added at the same moment wait for each other here.
        $branch = Branch::lockForUpdate()->findOrFail($data['branch_id']);
        $prefix = $this->numberPrefix($branch, $data);

        $last = $person->newQueryWithoutScopes()
            ->whereLike($person::NUMBER, "{$prefix}%")
            ->pluck($person::NUMBER)
            ->map(fn (string $number) => substr($number, strlen($prefix)))
            // Someone may have typed "LHR-2026-OLD".
            ->filter(fn (string $counter) => ctype_digit($counter))
            ->max(fn (string $counter) => (int) $counter);

        return sprintf('%s%04d', $prefix, $last + 1);
    }

    private function reload(Student|Teacher $person): Student|Teacher
    {
        return $person->unsetRelations()->load(['branch', 'user.profile']);
    }
}
