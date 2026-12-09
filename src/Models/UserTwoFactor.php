<?php

namespace Parth\LaravelRbacSuite\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserTwoFactor extends Model
{
    use HasFactory;

    protected $table = 'user_two_factor';

    protected $fillable = [
        'user_id',
        'secret_key',
        'is_enabled',
        'is_active',
        'is_setup_completed',
        'last_verified_window',
    ];

    public $timestamps = false;

    protected $casts = [
        'last_verified_window' => 'integer',
        'is_enabled' => 'boolean',
        'is_active' => 'boolean',
        'is_setup_completed' => 'boolean',
        // 2FA secrets are saved encrypted in the database (uses APP_KEY)
        'secret_key' => 'encrypted',
    ];

    protected $hidden = [
        'secret_key',
    ];

    /**
     * Relationship with User
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
