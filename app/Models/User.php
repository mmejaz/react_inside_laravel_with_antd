<?php

namespace App\Models;

use App\Casts\EncryptedEmail;
use App\Contracts\RecordsActivity;
use App\Services\ModuleService;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements RecordsActivity
{
    use HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'email_hash',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email' => EncryptedEmail::class,
        'email_verified_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // However it was changed: the user, an admin or a reset link.
        static::updated(function (User $user) {
            if ($user->wasChanged(['password', 'two_factor_secret'])) {
                $user->trustedDevices()->delete();
            }
        });
    }

    public function trustedDevices(): HasMany
    {
        return $this->hasMany(TrustedDevice::class);
    }

    public function loginSessions(): HasMany
    {
        return $this->hasMany(LoginSession::class);
    }

    /** Their personal details, if they filled them in. */
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    /** In whichever branch: this must find them for every viewer. */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class)->withoutGlobalScope('branch');
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class)->withoutGlobalScope('branch');
    }

    /** Where they work or study. A Super Admin needs none: every branch is theirs. */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class)->orderBy('name');
    }

    /** @return Collection<int, Branch> the branches whose data is theirs to work with */
    public function availableBranches(): Collection
    {
        return $this->isSuperAdmin() ? Branch::orderBy('name')->get() : $this->branches;
    }

    /**
     * The users the viewer may see: those of their own branches, and those in
     * no branch yet, or nobody could put them in one. The same as sees().
     */
    public function scopeVisibleTo(Builder $query, User $viewer): void
    {
        if (! $viewer->isSuperAdmin()) {
            $query->where(fn (Builder $query) => $query
                ->whereDoesntHave('branches')
                ->orWhereHas('branches', fn (Builder $query) => $query->whereKey($viewer->branches->modelKeys())));
        }
    }

    /**
     * The user's roles in every portal. Spatie's own roles() has only those of
     * the current portal, and is what can() checks. Always with what the roles
     * are asked for, so a user with several does not need a query for each.
     */
    public function portalRoles(): MorphToMany
    {
        return $this->morphToMany(Role::class, 'model', 'model_has_roles', 'model_id', 'role_id')
            ->withPivot('portal_id')
            ->with(['permissions', 'portal']);
    }

    /** Permissions given to the user without a role, in every portal. */
    public function portalPermissions(): MorphToMany
    {
        return $this->morphToMany(Permission::class, 'model', 'model_has_permissions', 'model_id', 'permission_id')
            ->withPivot('portal_id');
    }

    /** What the table of reset tokens knows the user by, instead of a readable email. */
    public function getEmailForPasswordReset(): string
    {
        return $this->email_hash;
    }

    public function activityValues(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'roles' => $this->portalRoles
                ->map(fn (Role $role) => $role->portal ? "{$role->portal->name}: {$role->name}" : $role->name)
                ->sort()->values()->all(),
            'branches' => $this->branches->pluck('name')->all(),
        ];
    }

    public function activityPortals(): array
    {
        return $this->portalRoles->flatMap->activityPortals()->unique('id')->values()->all();
    }

    public function activityBranches(): array
    {
        return $this->branches->map->only('id', 'name')->all();
    }

    /** What the QR code says. Fortify's own has the app name, which also names the session cookie. */
    public function twoFactorQrCodeUrl(): string
    {
        return app(TwoFactorAuthenticationProvider::class)->qrCodeUrl(
            config('app.authenticator_name'),
            $this->email,
            Fortify::currentEncrypter()->decrypt($this->two_factor_secret),
        );
    }

    /** A user has one role in a portal, or none, which gives no access there. */
    public function roleIn(int $portalId): ?Role
    {
        return $this->portalRoles->firstWhere('portal_id', $portalId);
    }

    public function isSuperAdmin(): bool
    {
        return $this->portalRoles->contains(fn (Role $role) => $role->isSuperAdmin());
    }

    /** @return Collection<int, string> what the user may do in the portal */
    public function permissionNames(int $portalId): Collection
    {
        if ($this->isSuperAdmin()) {
            return app(ModuleService::class)->permissionNames()->merge(Permission::pluck('name'))->unique()->values();
        }

        return $this->portalRoles->where('portal_id', $portalId)->flatMap->permissions
            ->concat($this->portalPermissions->where('pivot.portal_id', $portalId))
            ->pluck('name')->unique()->values();
    }

    /**
     * Whether the user may sign in to the portal this app runs as. It takes a
     * permission there; a Super Admin has them all, but works only in the Admin App.
     */
    public function mayEnterThisPortal(): bool
    {
        return $this->isSuperAdmin()
            ? config('app.super_admin_enters')
            : $this->permissionNames(getPermissionsTeamId() ?? 0)->isNotEmpty();
    }

    public function holdsAll(iterable $permissions, int $portalId): bool
    {
        return collect($permissions)->diff($this->permissionNames($portalId))->isEmpty();
    }

    /** Whether the other user is in one of this user's branches, or in none yet. The same as scopeVisibleTo(). */
    public function sees(User $other): bool
    {
        return $this->isSuperAdmin()
            || $other->branches->isEmpty()
            || $other->branches->intersect($this->branches)->isNotEmpty();
    }

    /**
     * Whether this user has all the access the other user or role has, portal
     * by portal, and all the branches of the other user. Nobody may give out,
     * or take over, more access than their own.
     */
    public function covers(User|Role $other): bool
    {
        if ($this->isSuperAdmin() || $other->isSuperAdmin()) {
            return $this->isSuperAdmin();
        }

        if ($other instanceof Role) {
            return $this->holdsAll($other->permissions->pluck('name'), $other->portal_id);
        }

        if ($other->branches->diff($this->branches)->isNotEmpty()) {
            return false;
        }

        return $other->portalRoles->pluck('portal_id')
            ->merge($other->portalPermissions->pluck('pivot.portal_id'))
            ->unique()
            ->every(fn (int $portalId) => $this->holdsAll($other->permissionNames($portalId), $portalId));
    }
}
