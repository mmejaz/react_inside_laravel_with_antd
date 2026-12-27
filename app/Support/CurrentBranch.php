<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * The branch that was chosen in the top bar. Every request names it itself
 * (resources/js/gateway/branch.js), so two browser tabs can be in two branches.
 */
class CurrentBranch
{
    public const HEADER = 'X-Branch-Id';

    /** The chosen branch, or null for all of the user's branches. */
    public function chosen(): ?int
    {
        $user = Auth::user();
        $id = request()->header(self::HEADER);

        if (! $user || blank($id)) {
            return null;
        }

        abort_unless(
            ctype_digit($id) && ($user->isSuperAdmin() || $user->branches->contains((int) $id)),
            403,
            'You are not in this branch any more. Reload the page.',
        );

        return (int) $id;
    }

    /**
     * The branches whose records can be seen now. Null means every branch: for
     * a Super Admin, and for commands and queued jobs, where nobody is signed in.
     *
     * @return array<int, int>|null
     */
    public function ids(): ?array
    {
        if (! $user = Auth::user()) {
            return app()->runningInConsole() ? null : [];
        }

        if ($chosen = $this->chosen()) {
            return [$chosen];
        }

        return $user->isSuperAdmin() ? null : $user->branches->modelKeys();
    }

    /** The branch a new record goes in: the chosen one, or the only one there is. */
    public function forNewRecord(): int
    {
        $branches = Auth::user()?->availableBranches() ?? collect();
        $branch = ($chosen = $this->chosen())
            ? $branches->find($chosen)
            : ($branches->count() === 1 ? $branches->first() : null);

        return $branch->id ?? $this->refuse('Choose a branch in the top bar first.');
    }

    /** Stops a record from going into a branch that the user is not in. */
    public function check(int $branchId): void
    {
        $user = Auth::user();

        if ($user && ! $user->availableBranches()->contains($branchId)) {
            $this->refuse('You are not in this branch.');
        }
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['branch_id' => $message]);
    }
}
