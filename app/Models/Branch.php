<?php

namespace App\Models;

use App\Contracts\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * One place of the college. A role says what someone may do; their branches say
 * with whose data.
 */
class Branch extends Model implements RecordsActivity
{
    protected $fillable = ['name', 'code', 'city', 'phone', 'address', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected $casts = ['is_active' => 'boolean'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function activityValues(): array
    {
        return [
            'name' => $this->name,
            'code' => $this->code,
            'city' => $this->city,
            'phone' => $this->phone,
            'address' => $this->address,
            'status' => $this->is_active ? 'Active' : 'Paused',
        ];
    }

    /** A branch is the same one in every portal. */
    public function activityPortals(): array
    {
        return [Portal::EVERY];
    }

    public function activityBranches(): array
    {
        return [$this->only('id', 'name')];
    }
}
