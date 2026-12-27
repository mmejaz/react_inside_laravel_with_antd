<?php

namespace App\Auth;

use App\Casts\EncryptedEmail;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use SensitiveParameter;

/** Finds the user who signs in, or forgot their password, by the hash of their email. */
class EmailHashUserProvider extends EloquentUserProvider
{
    public function retrieveByCredentials(#[SensitiveParameter] array $credentials): ?Authenticatable
    {
        if (isset($credentials['email'])) {
            $credentials['email_hash'] = EncryptedEmail::hash($credentials['email']);
            unset($credentials['email']);
        }

        return parent::retrieveByCredentials($credentials);
    }
}
