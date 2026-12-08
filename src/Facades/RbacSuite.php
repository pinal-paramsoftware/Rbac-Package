<?php

namespace Parth\LaravelRbacSuite\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string userModel()
 * @method static \Illuminate\Database\Eloquent\Model newUserModel()
 * @method static string guard()
 * @method static string dashboardUrl()
 * @method static \Parth\LaravelRbacSuite\Contracts\OtpGateway otpGateway(string $channel)
 * @method static string adminRoleName()
 * @method static bool isAdmin(?\Illuminate\Contracts\Auth\Authenticatable $user)
 *
 * @see \Parth\LaravelRbacSuite\RbacSuite
 */
class RbacSuite extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'rbac-suite';
    }
}
