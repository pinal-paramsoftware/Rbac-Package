<?php

namespace Parth\LaravelRbacSuite\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDevice extends Model
{
    use HasFactory;

    protected $table = 'user_devices';

    protected $fillable = [
        'user_id',
        'device_uuid',
        'device_name',
        'device_mac',
        'device_token_hash',
        'is_authorized',
        'last_authenticated_at',
    ];

    protected $casts = [
        'is_authorized' => 'boolean',
        'last_authenticated_at' => 'datetime',
    ];

    /**
     * The user that owns the device.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
