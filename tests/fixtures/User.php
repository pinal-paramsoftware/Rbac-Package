<?php

namespace Parth\LaravelRbacSuite\Tests\Fixtures;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    // The test app has no auth provider for this class, so the guard is set here
    protected $guard_name = 'web';

    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'email',
        'mobile_number',
        'mobile_verified_at',
        'password',
        'address',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'mobile_verified_at' => 'datetime',
        'deleted_at' => 'datetime',
        'password_updated_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Bootstrap model events for audit fields.
     */
    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (auth()->check() && empty($user->created_id)) {
                $user->created_id = auth()->id();
            }
        });

        static::updating(function (User $user) {
            if (auth()->check()) {
                $user->updated_id = auth()->id();
            }

            // Prevent overwriting created_id on update
            if ($user->isDirty('created_id') && ! empty($user->getOriginal('created_id'))) {
                $user->created_id = $user->getOriginal('created_id');
            }
        });

        static::deleting(function (User $user) {
            if (auth()->check() && ! $user->isForceDeleting()) {
                $user->deleted_id = auth()->id();
                $user->saveQuietly();
            }
        });

        static::restoring(function (User $user) {
            $user->deleted_id = null;
            if (auth()->check()) {
                $user->updated_id = auth()->id();
            }
        });
    }

    /**
     * Check if user account is active.
     */
    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    /**
     * Check if user has an Admin role.
     */
    public function isAdmin(): bool
    {
        if ($this->relationLoaded('roles')) {
            return $this->roles->contains(function ($role) {
                return strcasecmp($role->name, 'admin') === 0;
            });
        }

        return $this->roles()->whereRaw('LOWER(name) = ?', ['admin'])->exists();
    }

    /**
     * Relationship with UserTwoFactor
     */
    public function twoFactor()
    {
        return $this->hasOne(UserTwoFactor::class, 'user_id');
    }

    /**
     * Relationship with UserDevice
     */
    public function devices(): HasMany
    {
        return $this->hasMany(UserDevice::class, 'user_id');
    }

    /**
     * Audit: User who created this record
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_id');
    }

    /**
     * Audit: User who last updated this record
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_id');
    }

    /**
     * Audit: User who soft deleted this record
     */
    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_id');
    }

    /**
     * Audit: User who last updated this user's password
     */
    public function passwordUpdater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'password_updated_id');
    }
}
