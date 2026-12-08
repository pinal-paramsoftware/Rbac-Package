<?php

namespace Parth\LaravelRbacSuite\Support;

use Parth\LaravelRbacSuite\Models\AuthProviderSetting;
use Parth\LaravelRbacSuite\Models\AuthSetting;
use Parth\LaravelRbacSuite\Models\EmailLoginOtp;
use Parth\LaravelRbacSuite\Models\PasswordRule;
use Parth\LaravelRbacSuite\Models\Permission;
use Parth\LaravelRbacSuite\Models\Role;
use Parth\LaravelRbacSuite\Models\UserDevice;
use Parth\LaravelRbacSuite\Models\UserTwoFactor;

class RbacModelResolver
{
    /**
     * Map of model keys to package classes.
     *
     * @var array<string, string>
     */
    protected static array $models = [
        'role' => Role::class,
        'permission' => Permission::class,
        'auth_setting' => AuthSetting::class,
        'auth_provider_setting' => AuthProviderSetting::class,
        'password_rule' => PasswordRule::class,
        'email_login_otp' => EmailLoginOtp::class,
        'user_two_factor' => UserTwoFactor::class,
        'user_device' => UserDevice::class,
    ];

    /**
     * The model class that is used: exactly what config('rbac-suite.models') says
     * (rbac:install points it at the copies in App\Models).
     * Nothing is guessed; without an entry the package model is used.
     * Takes a key ('role') or the package class (Role::class).
     */
    public static function resolve(string $keyOrClass): string
    {
        $key = isset(static::$models[$keyOrClass]) ? $keyOrClass : array_search($keyOrClass, static::$models, true);

        return ($key ? config("rbac-suite.models.{$key}") : null) ?: (static::$models[$key] ?? $keyOrClass);
    }

    /**
     * Get all mapped models with their active implementations.
     *
     * @return array<string, string>
     */
    public static function getActiveMap(): array
    {
        $map = [];
        foreach (static::$models as $key => $packageClass) {
            $map[$packageClass] = static::resolve($key);
        }

        return $map;
    }
}
