<?php

namespace Parth\LaravelRbacSuite\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class AuthProviderSetting extends Model
{
    use HasFactory;

    public const PROVIDER_WHATSAPP = 'WHATSAPP';

    public const PROVIDER_SMTP = 'SMTP';

    public const PROVIDER_SMS = 'SMS';

    public const PROVIDER_MOBILE_OTP = 'SMS';

    public const PROVIDER_CAPTCHA = 'CAPTCHA';

    protected $table = 'auth_provider_settings';

    protected $fillable = [
        'provider_code',
        'host',
        'port',
        'encryption',
        'from_address',
        'from_name',
        'url',
        'token',
        'username',
        'password',
        'sender_id',
        'template',
        'timeout',
        'verify_ssl',
    ];

    protected $casts = [
        'port' => 'integer',
        'timeout' => 'integer',
        'verify_ssl' => 'boolean',
    ];

    protected $hidden = [
        'token',
        'password',
    ];

    public function getTokenAttribute($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return $value;
        }
    }

    public function setTokenAttribute($value): void
    {
        $this->attributes['token'] = ($value !== null && $value !== '')
            ? Crypt::encryptString($value)
            : null;
    }

    public function getPasswordAttribute($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return $value;
        }
    }

    public function setPasswordAttribute($value): void
    {
        $this->attributes['password'] = ($value !== null && $value !== '')
            ? Crypt::encryptString($value)
            : null;
    }
}
