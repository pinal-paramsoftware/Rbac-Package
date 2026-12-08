<?php

namespace Parth\LaravelRbacSuite\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuthSetting extends Model
{
    use HasFactory;

    public const CODE_CAPTCHA = 'CAPTCHA';

    public const CODE_EMAIL_OTP = 'EMAIL_VERIFY';

    public const CODE_MOBILE_OTP = 'MOBILE_VERIFY';

    public const CODE_WHATSAPP_OTP = 'WHATSAPP_VERIFY';

    public const CODE_TWO_FACTOR = 'TWO_FACTOR';

    public const CODE_MAC_FUNCTIONALITY = 'MAC_FUNCTIONALITY';

    public const CODE_REGISTRATION = 'SIGNUP_REGISTRATION';

    public const CODE_SIGNUP_REGISTRATION = 'SIGNUP_REGISTRATION';

    protected $fillable = [
        'auth_code',
        'auth_name',
        'is_enabled',
        'otp_attempt',
        'otp_reset_time',
        'otp_expiry_time',
        'is_active',
    ];

    public function getTable(): string
    {
        return config('rbac-suite.tables.authentication_settings', 'authentication_settings');
    }

    /**
     * Helper method to get setting by auth_code.
     */
    public static function getSetting(string $authCode): ?self
    {
        return self::where('auth_code', $authCode)
            ->where('is_enabled', 1)
            ->where('is_active', 1)
            ->first();
    }

    /**
     * Default authentication methods that must exist in the table.
     *
     * @return array<int, array<string, int|string|null>>
     */
    public static function defaultSettings(): array
    {
        return [
            [
                'auth_code' => self::CODE_CAPTCHA,
                'auth_name' => 'Captcha',
                'is_enabled' => 1,
                'otp_attempt' => null,
                'otp_reset_time' => null,
                'otp_expiry_time' => null,
                'is_active' => 1,
            ],
            [
                'auth_code' => self::CODE_EMAIL_OTP,
                'auth_name' => 'Email OTP',
                'is_enabled' => 0,
                'otp_attempt' => 5,
                'otp_reset_time' => 5,
                'otp_expiry_time' => 10,
                'is_active' => 1,
            ],
            [
                'auth_code' => self::CODE_MOBILE_OTP,
                'auth_name' => 'Mobile OTP',
                'is_enabled' => 0,
                'otp_attempt' => 5,
                'otp_reset_time' => 5,
                'otp_expiry_time' => 10,
                'is_active' => 1,
            ],
            [
                'auth_code' => self::CODE_WHATSAPP_OTP,
                'auth_name' => 'WhatsApp OTP',
                'is_enabled' => 0,
                'otp_attempt' => 5,
                'otp_reset_time' => 5,
                'otp_expiry_time' => 10,
                'is_active' => 1,
            ],
            [
                'auth_code' => self::CODE_TWO_FACTOR,
                'auth_name' => 'Two-Factor Authentication',
                'is_enabled' => 0,
                'otp_attempt' => 5,
                'otp_reset_time' => null,
                'otp_expiry_time' => 10,
                'is_active' => 1,
            ],
            [
                'auth_code' => self::CODE_MAC_FUNCTIONALITY,
                'auth_name' => 'MAC Functionality',
                'is_enabled' => 0,
                'otp_attempt' => null,
                'otp_reset_time' => null,
                'otp_expiry_time' => null,
                'is_active' => 1,
            ],
            [
                'auth_code' => self::CODE_REGISTRATION,
                'auth_name' => 'Signup / Registration',
                'is_enabled' => 1,
                'otp_attempt' => null,
                'otp_reset_time' => null,
                'otp_expiry_time' => null,
                'is_active' => 1,
            ],
        ];
    }

    /**
     * Check if registration is enabled.
     */
    public static function isRegistrationEnabled(): bool
    {
        self::ensureDefaultSettings();

        return (bool) self::where('auth_code', self::CODE_REGISTRATION)
            ->where('is_active', 1)
            ->value('is_enabled');
    }

    public static function ensureDefaultSettings(): void
    {
        foreach (self::defaultSettings() as $setting) {
            self::firstOrCreate(
                ['auth_code' => $setting['auth_code']],
                $setting
            );
        }
    }
}
