<?php

namespace App\Models\Concerns;

use App\Models\Branch;
use App\Support\CurrentBranch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * For every model whose records belong to one branch, such as a student or a
 * fee. Its table needs a `branch_id`. Queries then find only the records of the
 * branch in the top bar, and a new record goes into it, without any code in the
 * module. withoutGlobalScope('branch') looks in every branch.
 */
trait BelongsToBranch
{
    protected static function bootBelongsToBranch(): void
    {
        static::addGlobalScope('branch', function (Builder $query) {
            $ids = app(CurrentBranch::class)->ids();

            if ($ids !== null) {
                $query->whereIn($query->qualifyColumn('branch_id'), $ids);
            }
        });

        static::saving(function (Model $record) {
            $branch = app(CurrentBranch::class);
            $record->branch_id ??= $branch->forNewRecord();

            if ($record->isDirty('branch_id')) {
                $branch->check($record->branch_id);
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** For the models that keep a history, see RecordsActivity. */
    public function activityBranches(): array
    {
        return [$this->branch->only('id', 'name')];
    }
}
