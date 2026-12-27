<?php

namespace App\Services;

use App\Models\Portal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class PortalService
{
    public function __construct(private ActivityService $activities) {}

    public function list(array $filters): LengthAwarePaginator
    {
        return Portal::query()
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->whereAny(['name', 'slug'], 'like', "%{$search}%"))
            ->when(isset($filters['is_down']), fn ($query) => $query->where('is_down', (bool) $filters['is_down']))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 10);
    }

    /** Every portal by name, for the forms and filters of other pages. */
    public function options(): Collection
    {
        return Portal::orderBy('name')->get(['id', 'name']);
    }

    public function create(array $data): Portal
    {
        $portal = new Portal($data);
        $this->activities->track($portal, fn () => $portal->save());

        return $portal;
    }

    public function update(Portal $portal, array $data): Portal
    {
        $portal->fill($data);

        if ($portal->is_down && $portal->isThisApp()) {
            throw ValidationException::withMessages(['is_down' => 'This app runs on this portal, so it cannot be taken down from here.']);
        }

        if ($portal->isDirty('is_down')) {
            $portal->forceFill($portal->is_down
                ? ['down_at' => now(), 'up_at' => null]
                : ['up_at' => now()]);
        }

        $this->activities->track($portal, fn () => $portal->save());

        return $portal;
    }

    /** The old key and link stop working. */
    public function regenerateKey(Portal $portal): Portal
    {
        $this->activities->track($portal, fn () => $portal->renewSecretKey()->save(), ['Bypass key changed']);

        return $portal;
    }

    public function delete(Portal $portal): void
    {
        if ($portal->isThisApp()) {
            throw ValidationException::withMessages(['portal' => 'This app runs on this portal, so it cannot be deleted.']);
        }

        if ($count = $portal->roles()->count()) {
            throw ValidationException::withMessages([
                'portal' => "This portal has {$count} ".str('role')->plural($count).'. Delete them first.',
            ]);
        }

        $this->activities->track($portal, fn () => $portal->delete());
    }
}
