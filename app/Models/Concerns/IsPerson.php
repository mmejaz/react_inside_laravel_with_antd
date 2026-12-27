<?php

namespace App\Models\Concerns;

use App\Models\Portal;
use App\Models\User;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * For a record about a user, such as a student or a teacher. The user has the
 * name, the login, the roles and the profile, so the record has only the rest.
 *
 * The model says in ROLE which role such a person gets, in NUMBER the name of
 * the column with their number, and in STATUSES what their status can be.
 */
trait IsPerson
{
    use BelongsToBranch;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->user->name);
    }

    /** They are the same person in every portal. */
    public function activityPortals(): array
    {
        return [Portal::EVERY];
    }
}
