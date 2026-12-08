# Laravel RBAC Suite

An enterprise-grade, modular Role-Based Access Control (RBAC) and Multi-Layer Authentication Pipeline package for Laravel 11, 12, and 13.

[![Latest Version on Packagist](https://img.shields.io/packagist/v/pinal-paramsoftware/laravel-rbac-suite.svg?style=flat-square)](https://packagist.org/packages/pinal-paramsoftware/laravel-rbac-suite)
[![Total Downloads](https://img.shields.io/packagist/dt/pinal-paramsoftware/laravel-rbac-suite.svg?style=flat-square)](https://packagist.org/packages/pinal-paramsoftware/laravel-rbac-suite)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)

---

## Features

- **Granular RBAC Engine**: Fully integrated with `spatie/laravel-permission` using standard `{module}-{operation}` syntax (`role-view`, `role-create`, `user-view`, `permission-view`, etc.).
- **Admin Immunity**: Protected `Admin` role immune to deletion with automated core permission preservation.
- **Complete Permission Catalogue**: Default provision of all 20 granular permissions synchronized to the Admin role.
- **First-Run Login Flow**: Root URL (`/`) automatically redirects guests to `/login`, and authenticated users to the configured administrative dashboard.
- **Referential Integrity**: In-use roles and assigned permissions cannot be deleted while assigned to users.
- **User Master with Yajra DataTables**: Server-side user grid with instant search, real-time status toggle, admin password resets, and soft delete recovery.
- **6-Stage Secondary Authentication Pipeline**:
  - **GD Image Captcha**: Visual challenge with noise pixels, custom dimensions, and single-use challenge expiration.
  - **Email OTP**: 6-digit one-time passcodes dispatched via dynamic runtime SMTP reconfiguration with cooldown intervals.
  - **Mobile OTP**: External HTTP SMS Gateway integration with token and rate limits.
  - **WhatsApp OTP**: Official WhatsApp Business API / webhook integration.
  - **Two-Factor Authentication (TOTP)**: RFC 6238 Google Authenticator with QR code onboarding via `bacon/bacon-qr-code` and anti-replay protection.
  - **Hardware Device / MAC Authorization**: SHA-256 device token verification and hardware MAC inventory audit for native/managed environments.
- **Your code after install, like Laravel Breeze**:
  - `php artisan rbac:install` copies all code (controllers, models, services, routes, views, config, migrations, seeders, assets) into the normal Laravel folders, with your project's own namespaces (`App\...`, `Database\Seeders`).
  - Nothing in your project refers to the package afterwards, and install removes the package itself at the end (`composer remove`).
  - Running install again never overwrites a file you already have (only `--force` does).
- **Configurable UI Shell & Bundled Theme**: Bundled with a responsive Bootstrap 5 / Minia admin shell, copied into `resources/views` so every page extends `layouts.master` (change that one `@extends` line to use your own layout).
- **Additive migrations**: `Schema::hasTable` / `Schema::hasColumn` guards skip a table or column your project already has.
- **Decoupled Architecture**: Drop-in `HasRoleAccess` trait for host application User models with standard Spatie `HasRoles` fallback support.

---

## Requirements & Compatibility

| Component | Supported Versions | Tested Environment |
| :--- | :--- | :--- |
| **PHP** | `^8.2 \|\| ^8.3 \|\| ^8.4` | PHP 8.3.31 (cli) |
| **Laravel Framework** | `^11.0 \|\| ^12.0 \|\| ^13.0` | Laravel 13.38.0 |
| **Database** | MySQL 8.0+, PostgreSQL 14+, SQLite 3+ | SQLite (:memory:) & MySQL |

---

## How it works

The package is an installer, like Laravel Breeze. `rbac:install` copies its code into your project once; after that the code is yours.

```
Package (vendor/pinal-paramsoftware/...)        Your project after rbac:install
┌──────────────────────────────────┐            ┌──────────────────────────────────────────┐
│ src/Http/Controllers             │ ─────────> │ app/Http/Controllers/                    │
│ src/Models                       │            │ app/Models/                              │
│ src/Contracts, Rules, Services,  │  copy +    │ app/Contracts, Rules, Services,          │
│     Support, Traits              │  namespace │     Support, Traits                      │
│ routes/web.php                   │  rewrite   │ routes/web.php                           │
│ resources/views                  │            │ resources/views/                         │
│ resources/assets                 │            │ public/assets/                           │
│ config, database/migrations,     │            │ config/, database/migrations/,           │
│     database/seeders             │            │     database/seeders/                    │
│ rbac:install (the only command)  │            │ config/permission.php → App\Models\Role  │
└──────────────────────────────────┘            └──────────────────────────────────────────┘
```

- **Controllers, models and services** are normal classes in `app/`: `App\Http\Controllers\...`, `App\Models\Role`, `App\Traits\HasRoleAccess`, and so on. Nothing installed has "rbac" in its name.
- **Routes** are in your `routes/web.php`, which Laravel loads as usual.
- **Views** are in `resources/views/` with plain names (`view('roles.index')`, `@extends('layouts.master')`).
- **Assets** are in `public/assets/` and used with `asset('assets/...')`.
- **Spatie** uses the copied `App\Models\Role` and `App\Models\Permission` (set in `config/permission.php`).

---

## Installation & Setup

### 1. Require Package via Composer

```bash
composer require pinal-paramsoftware/laravel-rbac-suite
```

### 2. Install (one command)

```bash
php artisan rbac:install
```

This single command does everything:

1. **Copies all code into your project**, with your project's namespaces:

   | Files | Destination |
   | :--- | :--- |
   | Controllers | `app/Http/Controllers/` (`App\Http\Controllers`) |
   | Models | `app/Models/` (`App\Models`) |
   | Contracts, rules, services, support classes, traits | `app/Contracts/`, `app/Rules/`, `app/Services/`, `app/Support/`, `app/Traits/` |
   | Routes | `routes/web.php` |
   | Views | `resources/views/` |
   | UI assets | `public/assets/` |
   | Configuration | `config/auth-pipeline.php`, `config/permission.php` (there is no package config file: the admin role, user role, guard and mobile number rule are constants in the code) |
   | Migrations | `database/migrations/` |
   | Seeders | `database/seeders/` (`Database\Seeders`) |

2. **Adds the packages the code uses** to your `composer.json` (`composer require` of `spatie/laravel-permission`, `laravel/ui`, `yajra/laravel-datatables-oracle`, `pragmarx/google2fa-laravel`, `bacon/bacon-qr-code`). If composer can't run, install prints the command to run yourself.
3. **Runs the migrations** (`php artisan migrate`).
4. **Seeds** the roles, permissions, default settings and the default admin user (`Database\Seeders\AccessControlSeeder`).
5. **Removes the package** (`composer remove pinal-paramsoftware/laravel-rbac-suite`): all its code is in your project now. If composer can't run, install prints the command.

Running it again is safe: files that already exist are skipped and the seeders do not create duplicate rows.

To replace the copied files with fresh package copies (this overwrites your changes):

```bash
php artisan rbac:install --force
```

### 3. The package removes itself

The last step of `rbac:install` runs `composer remove pinal-paramsoftware/laravel-rbac-suite`. Your project keeps only its own code. To install again later, `composer require` the package again.

---

## User Model Integration

`rbac:install` replaces Laravel's default `app/Models/User.php` with this one (the `HasRoleAccess` trait from `app/Traits/` plus the extra fields). Once your `User.php` uses `HasRoleAccess`, install leaves it alone; `--force` replaces it again. If you keep your own `User.php`, add the trait to it yourself:

```php
namespace App\Models;

use App\Traits\HasRoleAccess;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasRoleAccess;

    protected $fillable = [
        'name',
        'email',
        'password',
        'mobile_number',
        'address',
        'is_active',
    ];
}
```

---
## Customization Guide

All files below are already in your project after `php artisan rbac:install`. Edit them directly.

### 1. Customizing Controllers
`php artisan rbac:install` copies the **full code** of every controller into `app/Http/Controllers/` (the `Auth` controllers go into `app/Http/Controllers/Auth/`). Only the namespace changes. `routes/web.php` points at these classes. Edit any method directly:

```php
namespace App\Http\Controllers;

// ...

class DashboardController extends BaseController
{
    public function index(Request $request): View
    {
        // the real code: change it as you like
    }
}
```

Running `php artisan rbac:install` again never overwrites a controller you already have. `php artisan rbac:install --force` replaces them with fresh copies from the package (your edits are lost; `composer require` the package again first).

### 2. Customizing Routes
All routes are in `routes/web.php`. Edit that file directly, and add your own routes to it as well.

`rbac:install` replaces the fresh Laravel `routes/web.php` (which only has the welcome page) with the package routes. Running install again never overwrites it once it has these routes, except with `--force`.

**Home page after login:** after login, register, password reset, password confirm and email verify, and on `/`, users go to `route('dashboard')`. To send them somewhere else, change `route('dashboard')` in those controllers.

### 3. Customizing Views

`php artisan rbac:install` copies the Blade views into your application's `resources/views/` folder. They are plain project views: edit them like any other view.

#### View Structure

All 36 Blade templates go into standard Laravel subdirectories under `resources/views/`:

```
resources/views/
├── dashboard.blade.php                 # Administrative dashboard
├── errors/
│   └── 404.blade.php                   # Page not found (theme style)
├── auth/
│   ├── login.blade.php                 # Login interface & captcha challenge
│   ├── register.blade.php              # Self-service user registration
│   ├── otp-verify.blade.php            # Primary email OTP verification
│   ├── mobile-otp-verify.blade.php     # SMS OTP verification screen
│   ├── whatsapp-otp-verify.blade.php   # WhatsApp OTP verification screen
│   ├── two-factor.blade.php            # 2FA entry container
│   ├── two-factor-setup.blade.php      # 2FA QR code onboarding screen
│   ├── two-factor-verify.blade.php     # 2FA authenticator verification
│   ├── verify.blade.php                # Email verification prompt
│   └── passwords/
│       ├── confirm.blade.php           # Password confirmation dialog
│       ├── email.blade.php             # Password reset email request
│       └── reset.blade.php             # New password submission
├── layouts/
│   ├── master.blade.php                # Primary layout container (sidebar + topbar)
│   ├── master-without-nav.blade.php    # Clean authentication layout shell
│   ├── head.blade.php                  # Global HTML head tags & font links
│   ├── title-meta.blade.php            # Meta tags & page title handler
│   ├── topbar.blade.php                # Top navigation bar, notifications & user menu
│   ├── sidebar.blade.php               # Left sidebar navigation links
│   ├── footer.blade.php                # Admin footer copyright notice
│   ├── right-sidebar.blade.php         # Layout customization drawer
│   └── vendor-scripts.blade.php        # Core JavaScript & bundle scripts
├── common-components/
│   └── breadcrumb.blade.php            # Page title & breadcrumb header component
├── master/
│   ├── AuthSettings/
│   │   └── setting.blade.php           # Security & authentication settings console
│   └── user/
│       ├── index.blade.php             # User master listing with DataTables
│       └── create.blade.php            # User creation & edit modal/form
├── roles/
│   ├── index.blade.php                 # Role management table & permissions audit
│   ├── create.blade.php                # Create new role with permission matrix
│   ├── edit.blade.php                  # Edit existing role permissions
│   └── show.blade.php                  # View role details & active assigned users
├── permissions/
│   ├── index.blade.php                 # Permission catalogue grid
│   ├── create.blade.php                # Register new modular permission
│   └── edit.blade.php                  # Update permission operations
└── emails/
    ├── otp.blade.php                   # HTML template for dispatched OTP emails
    └── smtp-test.blade.php             # Test email dispatched from admin console
```

#### Safe Customization Guidelines

- **Authentication Interfaces (`resources/views/auth/`)**: Safe to re-brand, apply custom CSS, adjust card styling, or embed corporate badges. Form field names (`email`, `password`, `otp`, `captcha`) and action routes should be preserved.
- **Admin Layout & Navigation (`resources/views/layouts/topbar.blade.php`, `sidebar.blade.php`, `footer.blade.php`)**: Safe to customize with custom company branding, logos, additional menu links, or header widgets.
- **Admin Dashboard (`resources/views/dashboard.blade.php`)**: Safe to replace with application-specific analytics, charts, and metrics widgets.
- **User & Role Modules (`resources/views/master/`, `roles/`, `permissions/`)**: Safe to customize layout, add custom profile fields, or inject custom JavaScript/CSS.
- **Email Notifications (`resources/views/emails/`)**: Safe to adjust email branding, logo, colors, and disclaimers.

#### Running install again

- **Default Behavior**: Running `php artisan rbac:install` again is non-destructive. A file that already exists in your project (a view, controller, model, config...) is **skipped** and never overwritten.
- **Forced Overwrite**: To replace all copied files with fresh package copies, pass the `--force` flag:
  ```bash
  php artisan rbac:install --force
  ```
  > [!CAUTION]
  > Using `--force` replaces all copied files (views, routes, controllers, models, config...) with the package copies. Commit your work in Git before forcing.

To get one original view back, delete it and run `php artisan rbac:install` again (only missing files are copied), or copy it from `vendor/pinal-paramsoftware/laravel-rbac-suite/resources/views/`.
### 4. Customizing Models
`php artisan rbac:install` copies the full code of every model into `app/Models/` (namespace `App\Models`), just like `php artisan make:model` would:

`Role`, `Permission`, `AuthSetting`, `AuthProviderSetting`, `PasswordRule`, `EmailLoginOtp`, `UserTwoFactor`, `UserDevice`

Edit them like any other model (relations, scopes, casts...). The copied controllers and services use them directly, and `config/permission.php` points Spatie at the copied `Role` and `Permission`.

A second `rbac:install` never overwrites a model you already have; `--force` replaces it.
### 5. Using your own SMS / WhatsApp provider
The default SMS and WhatsApp gateways post the OTP to the gateway URL saved on the settings page. To send through another provider (Twilio, Vonage, ...), write a class that implements `App\Contracts\OtpGateway` (copied by install):

```php
namespace App\Services;

use App\Contracts\OtpGateway;

class TwilioOtpGateway implements OtpGateway
{
    public function sendOtp(string $mobileNumber, string $otp): array
    {
        // send the message with your provider
        return ['success' => true]; // or ['success' => false, 'error' => 'provider_error']
    }
}
```

Then return it from `otpGateway()` in `app/Http/Controllers/Auth/LoginController.php`:

```php
protected function otpGateway(string $channel): OtpGateway
{
    return app($channel === 'whatsapp' ? WhatsAppOtpGatewayService::class : TwilioOtpGateway::class);
}
```

---

## Default Administrator Credentials

- **Email:** `admin@gmail.com`
- **Password:** `password`
- **Role:** `Admin` (granted all 20 package permissions)

> [!WARNING]
> Change the default password immediately after first login via `/master/user` or the Change Password screen!

---

## Changelog, Upgrading and Tests

- [CHANGELOG.md](CHANGELOG.md): what changed in each release.
- [UPGRADE.md](UPGRADE.md): breaking changes to handle when moving from 1.0.x.
- Run the tests with `composer install` then `vendor/bin/phpunit`. GitHub Actions runs them on PHP 8.2 / Laravel 11, PHP 8.3 / Laravel 12 and PHP 8.4 / Laravel 13.

---

## License

This package is open-sourced software licensed under the [MIT license](LICENSE).
