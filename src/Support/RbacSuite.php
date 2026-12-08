<?php

namespace Parth\LaravelRbacSuite\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Parth\LaravelRbacSuite\Contracts\OtpGateway;

/**
 * Small static helpers shared by the RBAC controllers, models and seeders.
 * Every method reads config/rbac-suite.php.
 */
class RbacSuite
{
    /**
     * Get the configured user model class name.
     * The ONLY place that reads rbac-suite.user_model: every controller, model,
     * migration, seeder and command asks here (RbacSuite::userModel()).
     * Empty setting -> the app's auth users model -> App\Models\User.
     */
    public static function userModel(): string
    {
        return config('rbac-suite.user_model') ?: (config('auth.providers.users.model') ?: 'App\Models\User');
    }

    /**
     * Create a new instance of the configured user model.
     */
    public static function newUserModel(): Model
    {
        $class = static::userModel();

        return new $class;
    }

    /**
     * Get the configured authentication guard.
     */
    public static function guard(): string
    {
        return (string) config('rbac-suite.guard', 'web');
    }

    /**
     * URL of the page users land on after login, register, password reset, confirm and
     * verify, and when they open '/'. Set the route name in rbac-suite.routes.dashboard_route.
     */
    public static function dashboardUrl(): string
    {
        return route(config('rbac-suite.routes.dashboard_route', 'dashboard'));
    }

    /**
     * The gateway that sends the login OTP for a channel ('sms' or 'whatsapp').
     * Set the class in rbac-suite.gateways.
     */
    public static function otpGateway(string $channel): OtpGateway
    {
        return app(config('rbac-suite.gateways.'.$channel));
    }

    /**
     * Get the admin role name.
     */
    public static function adminRoleName(): string
    {
        return (string) config('rbac-suite.roles.admin_name', 'Admin');
    }

    /**
     * Determine if a user is an administrator.
     */
    public static function isAdmin(?Authenticatable $user): bool
    {
        if ($user === null) {
            return false;
        }

        if (method_exists($user, 'isAdmin')) {
            return (bool) $user->isAdmin();
        }

        if (method_exists($user, 'hasRole')) {
            return (bool) $user->hasRole(static::adminRoleName());
        }

        return false;
    }
}
