<?php

namespace App\Models;

use App\Contracts\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * One application of the college, with its own link and maintenance mode.
 */
class Portal extends Model implements RecordsActivity
{
    public const ACTIVE = 'active';

    public const INACTIVE = 'inactive';

    /** Stands for all portals in the history. */
    public const EVERY = ['id' => null, 'name' => 'Every portal'];

    protected $fillable = [
        'name',
        'slug',
        'portal_link',
        'description',
        'status',
        'is_down',
        'maintenance_message',
    ];

    protected $attributes = [
        'status' => self::ACTIVE,
        'is_down' => false,
    ];

    protected $casts = [
        'is_down' => 'boolean',
        'down_at' => 'datetime',
        'up_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(fn (Portal $portal) => $portal->renewSecretKey());
    }

    /** The key that opens the portal during maintenance. */
    public function renewSecretKey(): static
    {
        return $this->forceFill(['maintenance_secret_key' => Str::random(32)]);
    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    public function activityValues(): array
    {
        return [
            'name' => $this->name,
            'slug' => $this->slug,
            'link' => $this->portal_link,
            'description' => $this->description,
            'status' => $this->status === self::ACTIVE ? 'Active' : 'Paused',
            'state' => $this->is_down ? 'Maintenance' : 'Online',
            'maintenance_message' => $this->maintenance_message,
        ];
    }

    public function activityPortals(): array
    {
        return [$this->only('id', 'name')];
    }

    /** Every branch uses the same portals. */
    public function activityBranches(): array
    {
        return [];
    }

    /** The portal this app runs as, or null before PortalSeeder has run. */
    public static function current(): ?self
    {
        return static::firstWhere('slug', config('app.portal_slug'));
    }

    /** True for the portal this app runs as (PORTAL_SLUG in .env). */
    public function isThisApp(): bool
    {
        return $this->getOriginal('slug') === config('app.portal_slug');
    }

    /** Closed until someone makes it active again. Unlike in maintenance, no key opens it. */
    public function isPaused(): bool
    {
        return $this->status === self::INACTIVE;
    }

    /** The link that opens the portal during maintenance. */
    public function bypassLink(): ?string
    {
        if (! $this->portal_link) {
            return null;
        }

        return $this->portal_link
            .(str_contains($this->portal_link, '?') ? '&' : '?')
            .'maintenance_key='.$this->maintenance_secret_key;
    }
}
