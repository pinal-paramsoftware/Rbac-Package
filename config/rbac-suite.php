<?php

return [

    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    |
    | Define the Eloquent model representing users in the host application.
    | The model may use the `Parth\LaravelRbacSuite\Traits\HasRbacUser` trait
    | or Spatie's `Spatie\Permission\Traits\HasRoles` trait.
    |
    */
    'user_model' => env('RBAC_USER_MODEL', 'App\\Models\\User'),

    /*
    |--------------------------------------------------------------------------
    | Authentication Guard
    |--------------------------------------------------------------------------
    |
    | The default authentication guard used for access control and sessions.
    |
    */
    'guard' => env('RBAC_GUARD', 'web'),

    /*
    |--------------------------------------------------------------------------
    | Default Roles & Administrator Designation
    |--------------------------------------------------------------------------
    |
    | Configure the role names used for system administrators and standard users.
    | The admin role is protected from accidental deletion.
    |
    */
    'roles' => [
        'admin_name' => 'Admin',
        'default_user_role' => 'User',
    ],

    /*
    |--------------------------------------------------------------------------
    | Routing Configuration
    |--------------------------------------------------------------------------
    |
    | All RBAC routes are in your routes/web.php (put there by rbac:install).
    | Edit that file to change them.
    |
    | dashboard_route: name of the route users land on after login, register,
    | password reset, password confirm and email verify, and when they open '/'.
    |
    */
    'routes' => [
        'dashboard_route' => env('RBAC_DASHBOARD_ROUTE', 'dashboard'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Customizable Application Controllers
    |--------------------------------------------------------------------------
    |
    | The class that runs for each controller. This list is the ONLY place the
    | package looks: nothing is guessed. `php artisan rbac:install` copies the
    | full controller code into App\Http\Controllers\Rbac and points these
    | entries at the copies. Point any entry at another class to use your own.
    |
    */
    'controllers' => [
        'AuthSettingController' => Parth\LaravelRbacSuite\Http\Controllers\AuthSettingController::class,
        'DashboardController' => Parth\LaravelRbacSuite\Http\Controllers\DashboardController::class,
        'PermissionController' => Parth\LaravelRbacSuite\Http\Controllers\PermissionController::class,
        'RoleController' => Parth\LaravelRbacSuite\Http\Controllers\RoleController::class,
        'RootRedirectController' => Parth\LaravelRbacSuite\Http\Controllers\RootRedirectController::class,
        'UserController' => Parth\LaravelRbacSuite\Http\Controllers\UserController::class,
        'ConfirmPasswordController' => Parth\LaravelRbacSuite\Http\Controllers\Auth\ConfirmPasswordController::class,
        'ForgotPasswordController' => Parth\LaravelRbacSuite\Http\Controllers\Auth\ForgotPasswordController::class,
        'LoginController' => Parth\LaravelRbacSuite\Http\Controllers\Auth\LoginController::class,
        'RegisterController' => Parth\LaravelRbacSuite\Http\Controllers\Auth\RegisterController::class,
        'ResetPasswordController' => Parth\LaravelRbacSuite\Http\Controllers\Auth\ResetPasswordController::class,
        'VerificationController' => Parth\LaravelRbacSuite\Http\Controllers\Auth\VerificationController::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Customizable Application Models
    |--------------------------------------------------------------------------
    |
    | The class used for each model. This list is the ONLY place the package
    | looks: nothing is guessed. `php artisan rbac:install` copies the full
    | model code into App\Models and points these entries at the copies.
    | Point any entry at another class to use your own.
    |
    */
    'models' => [
        'role' => Parth\LaravelRbacSuite\Models\Role::class,
        'permission' => Parth\LaravelRbacSuite\Models\Permission::class,
        'auth_setting' => Parth\LaravelRbacSuite\Models\AuthSetting::class,
        'auth_provider_setting' => Parth\LaravelRbacSuite\Models\AuthProviderSetting::class,
        'password_rule' => Parth\LaravelRbacSuite\Models\PasswordRule::class,
        'email_login_otp' => Parth\LaravelRbacSuite\Models\EmailLoginOtp::class,
        'user_two_factor' => Parth\LaravelRbacSuite\Models\UserTwoFactor::class,
        'user_device' => Parth\LaravelRbacSuite\Models\UserDevice::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | SMS and WhatsApp OTP Gateways
    |--------------------------------------------------------------------------
    |
    | The class that sends the login OTP for each channel. The default classes
    | post to the gateway URL saved on the settings page. To use another
    | provider (Twilio, Vonage, ...), write a class that implements
    | Parth\LaravelRbacSuite\Contracts\OtpGateway and set it here.
    |
    */
    'gateways' => [
        'sms' => Parth\LaravelRbacSuite\Services\MobileOtpSmsGatewayService::class,
        'whatsapp' => Parth\LaravelRbacSuite\Services\WhatsAppOtpGatewayService::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Application Branding
    |--------------------------------------------------------------------------
    |
    | Brand title and logos displayed in the topbar, sidebar, and auth screens.
    |
    */
    'brand' => [
        'name' => env('APP_NAME', 'RBAC Suite'),
        'logo_sm' => '/vendor/rbac-suite/images/logo-sm.png',
        'logo_dark' => '/vendor/rbac-suite/images/logo-dark.png',
        'logo_light' => '/vendor/rbac-suite/images/logo-light.png',
    ],

    /*
    |--------------------------------------------------------------------------
    | Public Assets Prefix
    |--------------------------------------------------------------------------
    |
    | Default prefix used by rbac_asset() helper when serving assets.
    |
    */
    'assets_prefix' => env('RBAC_ASSETS_PREFIX', 'vendor/rbac-suite'),

    /*
    |--------------------------------------------------------------------------
    | Mobile Number Format
    |--------------------------------------------------------------------------
    |
    | Used by registration, the admin user form and Mobile/WhatsApp OTP.
    | Default: international (E.164) numbers, 8 to 15 digits with an optional
    | leading +, e.g. +14155552671, +447911123456, +919876543210.
    | Change it to limit numbers to one country, e.g. India: '/^(?:\+91)?[6-9]\d{9}$/'.
    |
    */
    'mobile_number_regex' => '/^\+?[1-9]\d{7,14}$/',

    /*
    |--------------------------------------------------------------------------
    | Database Migrations
    |--------------------------------------------------------------------------
    |
    | When enabled, package database migrations will be automatically loaded
    | by the service provider unless already published to database/migrations.
    | Set to false if you manage migrations exclusively in the host application.
    |
    */
    'load_migrations' => env('RBAC_LOAD_MIGRATIONS', true),

    /*
    |--------------------------------------------------------------------------
    | Database Table Overrides
    |--------------------------------------------------------------------------
    |
    | Custom table names if the host application has specific naming policies.
    |
    */
    'tables' => [
        'users' => 'users',
        'authentication_settings' => 'authentication_settings',
        'auth_provider_settings' => 'auth_provider_settings',
        'password_rules' => 'password_rules',
        'email_login_otp' => 'email_login_otp',
        'user_two_factor' => 'user_two_factor',
        'user_devices' => 'user_devices',
    ],

];
