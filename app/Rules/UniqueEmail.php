<?php

namespace App\Rules;

use App\Casts\EncryptedEmail;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Laravel's own "unique" rule cannot read encrypted emails. */
class UniqueEmail implements ValidationRule
{
    /** @param  User|null  $except  the user who may keep their email */
    public function __construct(private ?User $except = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $isTaken = is_string($value) && User::where('email_hash', EncryptedEmail::hash($value))
            ->when($this->except, fn ($query, User $user) => $query->whereKeyNot($user->id))
            ->exists();

        if ($isTaken) {
            $fail('validation.unique')->translate();
        }
    }
}
