<?php

namespace App\Services;

use App\Models\Module;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * Every portal's modules, to show or hide them. They are written in the code
 * and saved by modules:sync (see ModuleService), so none is added here.
 */
class ModuleLookupService
{
    public function __construct(private ActivityService $activities) {}

    public function list(array $filters): LengthAwarePaginator
    {
        return Module::query()
            ->with('portal')
            // One that left the code has no page to show.
            ->whereJsonLength('actions', '>', 0)
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->whereAny(['label', 'key'], 'like', "%{$search}%"))
            ->when($filters['portal_id'] ?? null, fn ($query, $portalId) => $query->where('portal_id', $portalId))
            ->when(isset($filters['is_hidden']), fn ($query) => $query->where('is_hidden', (bool) $filters['is_hidden']))
            ->orderBy('portal_id')
            ->orderBy('sort_order')
            ->paginate($filters['per_page'] ?? 10);
    }

    public function setHidden(Module $module, bool $isHidden): Module
    {
        if ($isHidden && ! $module->canBeHidden()) {
            throw ValidationException::withMessages(['module' => 'This page shows and hides the others, so it cannot be hidden.']);
        }

        $this->activities->track($module, fn () => $module->update(['is_hidden' => $isHidden]));

        return $module;
    }
}
