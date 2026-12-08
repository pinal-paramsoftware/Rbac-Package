<?php

namespace Parth\LaravelRbacSuite\Support;

use Parth\LaravelRbacSuite\Http\Controllers\Auth\ConfirmPasswordController;
use Parth\LaravelRbacSuite\Http\Controllers\Auth\ForgotPasswordController;
use Parth\LaravelRbacSuite\Http\Controllers\Auth\LoginController;
use Parth\LaravelRbacSuite\Http\Controllers\Auth\RegisterController;
use Parth\LaravelRbacSuite\Http\Controllers\Auth\ResetPasswordController;
use Parth\LaravelRbacSuite\Http\Controllers\Auth\VerificationController;
use Parth\LaravelRbacSuite\Http\Controllers\AuthSettingController;
use Parth\LaravelRbacSuite\Http\Controllers\DashboardController;
use Parth\LaravelRbacSuite\Http\Controllers\PermissionController;
use Parth\LaravelRbacSuite\Http\Controllers\RoleController;
use Parth\LaravelRbacSuite\Http\Controllers\RootRedirectController;
use Parth\LaravelRbacSuite\Http\Controllers\UserController;

class RbacControllerResolver
{
    /**
     * Map of controller aliases / short names to package classes.
     *
     * @var array<string, string>
     */
    protected static array $packageClasses = [
        'AuthSettingController' => AuthSettingController::class,
        'DashboardController' => DashboardController::class,
        'PermissionController' => PermissionController::class,
        'RoleController' => RoleController::class,
        'RootRedirectController' => RootRedirectController::class,
        'UserController' => UserController::class,
        'ConfirmPasswordController' => ConfirmPasswordController::class,
        'ForgotPasswordController' => ForgotPasswordController::class,
        'LoginController' => LoginController::class,
        'RegisterController' => RegisterController::class,
        'ResetPasswordController' => ResetPasswordController::class,
        'VerificationController' => VerificationController::class,
    ];

    /**
     * The controller class that runs: exactly what config('rbac-suite.controllers') says
     * (rbac:install points it at the copies in App\Http\Controllers\Rbac).
     * Nothing is guessed; without an entry the package controller runs.
     */
    public static function resolve(string $controllerClassOrAlias): string
    {
        $packageClass = static::$packageClasses[$controllerClassOrAlias] ?? $controllerClassOrAlias;

        return config('rbac-suite.controllers.'.class_basename($packageClass)) ?: $packageClass;
    }

    /**
     * Get all mapped controllers with their active implementations.
     *
     * @return array<string, string>
     */
    public static function getActiveMap(): array
    {
        $map = [];
        foreach (static::$packageClasses as $alias => $packageClass) {
            $map[$packageClass] = static::resolve($packageClass);
        }

        return $map;
    }
}
