<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A user's personal details. On their My Account page they can change only the picture. */
class Profile extends Model
{
    public const GENDERS = ['male', 'female', 'other'];

    protected $fillable = [
        'date_of_birth',
        'gender',
        'phone',
        'father_name',
        'father_phone',
        'country',
        'state',
        'city',
        'postal_code',
        'address',
        'linkedin',
        'github',
    ];

    protected $casts = ['date_of_birth' => 'date:Y-m-d'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Everything but the picture. */
    public function details(): array
    {
        return [
            ...array_fill_keys($this->fillable, null),
            ...$this->only($this->fillable),
            'date_of_birth' => $this->date_of_birth?->format('Y-m-d'),
        ];
    }

    /** Only for the user themself. A new picture has a new address, so browsers can keep the old one. */
    public function pictureUrl(): ?string
    {
        return $this->picture ? '/api/profile/picture?v='.md5($this->picture) : null;
    }
}
