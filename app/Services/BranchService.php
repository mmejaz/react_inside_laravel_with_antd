<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class BranchService
{
    public function __construct(private ActivityService $activities) {}

    public function list(array $filters): LengthAwarePaginator
    {
        return Branch::query()
            ->withCount('users')
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->whereAny(['name', 'code', 'city'], 'like', "%{$search}%"))
            ->when(isset($filters['is_active']), fn ($query) => $query->where('is_active', (bool) $filters['is_active']))
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 10);
    }

    /** The branches whose people the user may see and give a branch to, for the forms and filters of other pages. */
    public function options(User $user): Collection
    {
        return $user->availableBranches()->map->only('id', 'name', 'is_active');
    }

    public function create(array $data): Branch
    {
        return $this->save(new Branch, $data);
    }

    public function update(Branch $branch, array $data): Branch
    {
        return $this->save($branch, $data);
    }

    public function delete(Branch $branch): void
    {
        if ($count = $branch->users()->count()) {
            throw ValidationException::withMessages([
                'branch' => "This branch has {$count} ".str('user')->plural($count).'. Move them to another branch first, or pause this one.',
            ]);
        }

        $this->activities->track($branch, fn () => $branch->delete());
    }

    private function save(Branch $branch, array $data): Branch
    {
        $this->activities->track($branch, fn () => $branch->fill($data)->save());

        return $branch->loadCount('users');
    }
}
