<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\ComparesCastableAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Stores an email encrypted with APP_KEY. The same email looks different each
 * time it is encrypted, so the database cannot search for it: that is what the
 * hash in the "_hash" column is for. Without APP_KEY nobody can guess emails
 * from the hashes, and with another APP_KEY nobody can sign in.
 */
class EncryptedEmail implements CastsAttributes, ComparesCastableAttributes
{
    /** The same for "Ali@x.test" and "ali@x.test". */
    public static function hash(string $email): string
    {
        return hash_hmac('sha256', Str::lower(trim($email)), config('app.key'));
    }

    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : Crypt::decryptString($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        return [
            $key => $value === null ? null : Crypt::encryptString($value),
            "{$key}_hash" => $value === null ? null : self::hash($value),
        ];
    }

    public function compare(Model $model, string $key, mixed $firstValue, mixed $secondValue): bool
    {
        return $this->get($model, $key, $firstValue, []) === $this->get($model, $key, $secondValue, []);
    }
}
