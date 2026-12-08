<?php

namespace Parth\LaravelRbacSuite\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class UserDevice extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'is_authorized' => 'boolean',
        'last_authenticated_at' => 'datetime',
    ];

    protected $table = 'user_devices';

    /**
     * The user that owns this authorized device.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
