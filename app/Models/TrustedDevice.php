<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A browser in which the user signs in without the MFA code, until it expires. */
class TrustedDevice extends Model
{
    public const DAYS = 30;

    protected $fillable = ['token_hash', 'ip_address', 'user_agent', 'last_used_at', 'expires_at'];

    protected $hidden = ['token_hash'];

    protected $casts = ['last_used_at' => 'datetime', 'expires_at' => 'datetime'];
}
