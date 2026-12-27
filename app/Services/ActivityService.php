<?php

namespace App\Services;

use App\Contracts\RecordsActivity;
use App\Models\Branch;
use App\Models\Module;
use App\Models\Portal;
use App\Models\Role;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Support\CurrentBranch;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

/**
 * The history of a record: who changed it, when, and what it was before.
 */
class ActivityService
{
    /** The resources that have a history, named as their tables are. */
    public const RECORDS = [
        'users' => User::class,
        'roles' => Role::class,
        'portals' => Portal::class,
        'modules' => Module::class,
        'branches' => Branch::class,
        'students' => Student::class,
        'teachers' => Teacher::class,
    ];

    public function __construct(private CurrentBranch $branch) {}

    /** The history keeps emails encrypted too, as the users table does. */
    public static function encryptEmail(array $values): array
    {
        return isset($values['email']) ? [...$values, 'email' => Crypt::encryptString($values['email'])] : $values;
    }

    public static function decryptEmail(array $values): array
    {
        return isset($values['email']) ? [...$values, 'email' => Crypt::decryptString($values['email'])] : $values;
    }

    /** What happened to every record the viewer may know of, the newest first. */
    public function list(array $filters, User $viewer): LengthAwarePaginator
    {
        return $this->visibleTo($viewer)
            // The one in the top bar, then the one in the table's filter.
            ->when($this->branch->chosen(), fn ($query, $branchId) => $query->whereJsonContains('properties->branch_ids', $branchId))
            ->when($filters['branch_id'] ?? null, fn ($query, $branchId) => $query->whereJsonContains('properties->branch_ids', (int) $branchId))
            ->with('subject')
            // It has the names of the record and of who changed it.
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->whereLike('description', "%{$search}%"))
            ->when($filters['module'] ?? null, fn ($query, $module) => $query->inLog($module))
            ->when($filters['portal_id'] ?? null, fn ($query, $portalId) => $query->whereJsonContains('properties->portal_ids', (int) $portalId))
            ->when($filters['event'] ?? null, fn ($query, $event) => $query->forEvent($event))
            ->latest('id')
            ->paginate($filters['per_page'] ?? 10);
    }

    public function canSee(User $viewer, Activity $activity): bool
    {
        return $this->visibleTo($viewer)->whereKey($activity->getKey())->exists();
    }

    /** The entries of the viewer's branches, and those of no branch: what all branches share, and users in none. */
    private function visibleTo(User $viewer): Builder
    {
        return Activity::query()->unless($viewer->isSuperAdmin(), fn ($query) => $query->where(function ($query) use ($viewer) {
            $query->whereJsonLength('properties->branch_ids', 0)
                // Written before there were branches.
                ->orWhereJsonDoesntContainKey('properties->branch_ids');

            foreach ($viewer->branches->modelKeys() as $branchId) {
                $query->orWhereJsonContains('properties->branch_ids', $branchId);
            }
        }));
    }

    /** The record whose history is asked for. */
    public function record(string $resource, int $id): Model&RecordsActivity
    {
        return self::RECORDS[$resource]::findOrFail($id);
    }

    /** What happened to one record, the newest first. */
    public function listFor(Model&RecordsActivity $record, array $filters): LengthAwarePaginator
    {
        return Activity::forSubject($record)->with('subject')->latest('id')->paginate($filters['per_page'] ?? 10);
    }

    /** The name of who added the record, if that was written down. */
    public function createdBy(Model&RecordsActivity $record): ?string
    {
        return Activity::forSubject($record)->forEvent('created')->first()?->properties['by']['name'] ?? null;
    }

    /**
     * Runs a change and writes it down as one entry, roles and permissions
     * included. Both are saved, or neither.
     *
     * @param  array<int, string>  $notes  what changed but must not be shown, such as a password
     * @param  User|null  $by  when nobody is signed in
     */
    public function track(Model&RecordsActivity $record, Closure $change, array $notes = [], ?User $by = null): mixed
    {
        return DB::transaction(function () use ($record, $change, $notes, $by) {
            $existed = $record->exists;
            $before = $existed ? $record->fresh() : null;
            $old = $before?->activityValues() ?? [];
            $oldPortals = $before?->activityPortals() ?? [];
            $oldBranches = $before?->activityBranches() ?? [];

            $result = $change();

            $after = $record->exists ? $record->fresh() : null;
            $new = $after?->activityValues() ?? [];
            // A role taken away in a portal is that portal's history too.
            $portals = collect($after?->activityPortals())->concat($oldPortals)->unique('id')->sortBy('name')->values();
            // Someone who moved is in the history of the branch they left too.
            $branches = collect($after?->activityBranches())->concat($oldBranches)->unique('id')->sortBy('name')->values();
            // Nothing and an empty list are the same: a user added without roles has no change there.
            $changed = collect($old + $new)->keys()
                ->filter(fn (string $field) => ($old[$field] ?? null ?: null) !== ($new[$field] ?? null ?: null));

            if ($changed->isEmpty() && ! $notes) {
                return $result;
            }

            $event = match (true) {
                ! $existed => 'created',
                $record->exists => 'updated',
                default => 'deleted',
            };

            // New permissions alone do not change the role's own row.
            if ($event === 'updated') {
                $record->touch();
            }

            $by ??= Auth::user();
            $name = $new['name'] ?? $old['name'];
            $author = $by->name ?? 'System';

            activity($record->getTable())
                ->performedOn($record)
                ->causedBy($by)
                ->event($event)
                ->withProperties([
                    'old' => self::encryptEmail(collect($old)->only($changed)->all()),
                    'attributes' => self::encryptEmail(collect($new)->only($changed)->all()),
                    'notes' => $notes,
                    // Kept here, so the history still has the names after either is deleted.
                    'name' => $name,
                    'portals' => $portals->pluck('name')->all(),
                    'portal_ids' => $portals->pluck('id')->filter()->values()->all(),
                    'branches' => $branches->pluck('name')->all(),
                    'branch_ids' => $branches->pluck('id')->all(),
                    'by' => $by ? self::encryptEmail($by->only('name', 'email')) : null,
                ])
                ->log("{$name} {$event} by {$author}");

            return $result;
        });
    }
}
