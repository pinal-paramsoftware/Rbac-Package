<?php

namespace Parth\LaravelRbacSuite;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Parth\LaravelRbacSuite\Contracts\OtpGateway;

class RbacSuite
{
    /**
     * Package version.
     */
    public const VERSION = '1.0.6';

    /**
     * Resolve the active controller class.
     */
    public function controller(string $class): string
    {
        return Support\RbacControllerResolver::resolve($class);
    }

    /**
     * Resolve the active model class.
     */
    public function model(string $key): string
    {
        return Support\RbacModelResolver::resolve($key);
    }

    /**
     * Get the configured user model class name.
     * The ONLY place that reads rbac-suite.user_model: every controller, model,
     * migration, seeder and command asks here (RbacSuite::userModel()).
     * Empty setting -> the app's auth users model -> App\Models\User.
     */
    public function userModel(): string
    {
        return config('rbac-suite.user_model') ?: (config('auth.providers.users.model') ?: 'App\\Models\\User');
    }

    /**
     * Create a new instance of the configured user model.
     */
    public function newUserModel(): Model
    {
        $class = $this->userModel();

        return new $class;
    }

    /**
     * Get the configured authentication guard.
     */
    public function guard(): string
    {
        return (string) config('rbac-suite.guard', 'web');
    }

    /**
     * URL of the page users land on after login, register, password reset, confirm and
     * verify, and when they open '/'. Set the route name in rbac-suite.routes.dashboard_route.
     */
    public function dashboardUrl(): string
    {
        return route(config('rbac-suite.routes.dashboard_route', 'dashboard'));
    }

    /**
     * The gateway that sends the login OTP for a channel ('sms' or 'whatsapp').
     * Set the class in rbac-suite.gateways.
     */
    public function otpGateway(string $channel): OtpGateway
    {
        return app(config('rbac-suite.gateways.'.$channel));
    }

    /**
     * Get the admin role name.
     */
    public function adminRoleName(): string
    {
        return (string) config('rbac-suite.roles.admin_name', 'Admin');
    }

    /**
     * Determine if a user is an administrator.
     */
    public function isAdmin(?Authenticatable $user): bool
    {
        if ($user === null) {
            return false;
        }

        if (method_exists($user, 'isAdmin')) {
            return (bool) $user->isAdmin();
        }

        if (method_exists($user, 'hasRole')) {
            return (bool) $user->hasRole($this->adminRoleName());
        }

        return false;
    }

    /**
     * Resolve the active view name preferring direct host views.
     */
    public function resolveView(string $view): string
    {
        return Support\RbacViewResolver::resolve($view);
    }

    /**
     * Render the resolved view instance.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $mergeData
     */
    public function view(string $view, array $data = [], array $mergeData = []): View
    {
        return Support\RbacViewResolver::make($view, $data, $mergeData);
    }
}
