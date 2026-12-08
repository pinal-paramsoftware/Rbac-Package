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
        'logo_sm' => '/assets/images/logo-sm.png',
        'logo_dark' => '/assets/images/logo-dark.png',
        'logo_light' => '/assets/images/logo-light.png',
    ],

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
