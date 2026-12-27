<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A browser that is signed in, or a guest's. Laravel itself writes them (SESSION_DRIVER=database). */
class LoginSession extends Model
{
    protected $table = 'sessions';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    // With these someone could take over the session.
    protected $hidden = ['id', 'payload'];

    // Laravel writes the time as a number.
    protected $dateFormat = 'U';

    protected $casts = ['last_activity' => 'datetime'];
}
