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
- **Fully Publishable & Customizable**:
  - All core components (controllers, models, routes, views, configs, migrations, seeders, assets) can be published to conventional Laravel locations.
  - Smart automatic resolution: published classes and templates take precedence without requiring hacks in vendor files.
  - Upgrades remain 100% safe: non-destructive publishing protects existing application files.
- **Configurable UI Shell & Bundled Theme**: Bundled with a responsive Bootstrap 5 / Minia admin shell, published into `resources/views` so every page extends `layouts.master` (change that one `@extends` line to use your own layout).
- **Safe Additive Database Architecture**: Existence guards (`Schema::hasTable`, `Schema::hasColumn`) and manifest-tracked rollbacks (`SchemaTracker`) prevent dropping pre-existing host tables or columns.
- **Decoupled Architecture**: Drop-in `HasRbacUser` trait for host application User models with standard Spatie `HasRoles` fallback support.

---

## Requirements & Compatibility

| Component | Supported Versions | Tested Environment |
| :--- | :--- | :--- |
| **PHP** | `^8.2 \|\| ^8.3 \|\| ^8.4` | PHP 8.3.31 (cli) |
| **Laravel Framework** | `^11.0 \|\| ^12.0 \|\| ^13.0` | Laravel 13.38.0 |
| **Database** | MySQL 8.0+, PostgreSQL 14+, SQLite 3+ | SQLite (:memory:) & MySQL |

---

## Package Architecture & Upgrade Strategy

The package maintains a clean boundary between package-managed foundations and application-owned customizations:

```
Package-Managed (vendor/...)               Application-Owned (app/..., config/..., etc.)
┌─────────────────────────────────┐         ┌───────────────────────────────────────────┐
│ • RbacSuiteServiceProvider      │         │ • config/rbac-suite.php                   │
│ • Reusable Security Services    │ ──────> │ • routes/web.php                          │
│ • Fallback Views & Directives   │ (publish│ • resources/views/ (direct views)         │
│ • RbacViewResolver              │  tags)  │ • app/Http/Controllers/Rbac/             │
│ • RbacControllerResolver        │         │ • app/Models/                             │
│ • RbacModelResolver             │         │ • database/migrations/                    │
│ • Base Controllers & Models     │         │ • database/seeders/                       │
│ • Safe Seeders & Install Cmd    │         │ • public/vendor/rbac-suite/               │
│ • Default Public Assets         │         │                                           │
└─────────────────────────────────┘         └───────────────────────────────────────────┘
```

### Precedence Rules

1. **Controllers**: The class listed for it in `config('rbac-suite.controllers')` handles the requests. `rbac:install` points every entry at the copies in `App\Http\Controllers\Rbac\...`. Nothing is guessed from class names.
2. **Routes**: All routes are in your `routes/web.php`, which Laravel loads as usual. The package loads no route file itself.
3. **Views**: The package implements a three-tier view resolution strategy (`RbacViewResolver`):
   - **Tier 1 (Host Application Direct View)**: `resources/views/{path}` (highest priority; e.g. `resources/views/auth/login.blade.php`).
   - **Tier 2 (Legacy Vendor Override)**: `resources/views/vendor/rbac-suite/{path}` (retained for backward compatibility).
   - **Tier 3 (Package Bundled Fallback)**: `vendor/pinal-paramsoftware/laravel-rbac-suite/resources/views/{path}`.
4. **Models**: The class listed for it in `config('rbac-suite.models')` is used. `rbac:install` points every entry at the copies in `App\Models\...`. Nothing is guessed from class names, so an unrelated `App\Models\Role` of your own is never picked up by accident.
5. **Assets**: `rbac_asset()` builds URLs under `public/vendor/rbac-suite/...` (where `rbac:install` publishes the assets) without checking the disk. Set `RBAC_ASSETS_PREFIX` to serve them from another folder or a CDN.

---

## Installation & Setup

### 1. Require Package via Composer

```bash
composer require pinal-paramsoftware/laravel-rbac-suite
```

Composer auto-discovers `RbacSuiteServiceProvider` and the `RbacSuite` facade.

### 2. Install (one command)

```bash
php artisan rbac:install
```

This single command does everything:

1. **Publishes all package files** into your project (tag `rbac-suite`):

   | Files | Destination |
   | :--- | :--- |
   | Configuration | `config/rbac-suite.php`, `config/auth-pipeline.php` |
   | Routes | `routes/web.php` |
   | Views | `resources/views/` |
   | UI assets | `public/vendor/rbac-suite/` |
   | Controllers | `app/Http/Controllers/Rbac/` |
   | Models | `app/Models/` (full model code, same as `php artisan make:model`) |
   | Migrations | `database/migrations/` |
   | Seeders | `database/seeders/` |

2. **Runs the migrations** (`php artisan migrate`).
3. **Seeds** the roles, permissions, default settings and the default admin user.

Running it again is safe: files that already exist are skipped and the seeders do not create duplicate rows.

To replace published files with fresh package copies (this overwrites your changes):

```bash
php artisan rbac:install --force
```

---

## User Model Integration

In your `App\Models\User` model (`app/Models/User.php`), add the `HasRbacUser` trait (or standard Spatie `HasRoles`):

```php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Parth\LaravelRbacSuite\Traits\HasRbacUser;

class User extends Authenticatable
{
    use HasRbacUser;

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
`php artisan rbac:install` copies the **full code** of every controller into `app/Http/Controllers/Rbac/` (the `Auth` controllers go into `app/Http/Controllers/Rbac/Auth/`). Only the namespace changes. It also points the `controllers` list in `config/rbac-suite.php` at these copies, so they are the ones that run. Edit any method directly:

```php
namespace App\Http\Controllers\Rbac;

use Parth\LaravelRbacSuite\Http\Controllers\BaseController;
// ...

class DashboardController extends BaseController
{
    public function index(Request $request): View
    {
        // the real code: change it as you like
    }
}
```

Running `php artisan rbac:install` again never overwrites a controller you already have. `php artisan rbac:install --force` replaces them with fresh copies from the package (your edits are lost).

### 2. Customizing Routes
All RBAC routes are in `routes/web.php`. Edit that file directly, and add your own routes to it as well.

`rbac:install` replaces the fresh Laravel `routes/web.php` (which only has the welcome page) with the package routes. Running install again never overwrites it once it has the RBAC routes, except with `--force`.

**Home page after login:** after login, register, password reset, password confirm and email verify, and on `/`, users go to the route named in `routes.dashboard_route` in `config/rbac-suite.php` (default `dashboard`). To send them somewhere else, set it to another route name, for example `RBAC_DASHBOARD_ROUTE=orders.index` in `.env`.

### 3. Customizing Views

`php artisan rbac:install` publishes the package Blade views directly into your application's `resources/views/` folder, so you can edit them without nested vendor paths.

#### Published Host View Structure

All 35 package Blade templates map directly to standard Laravel subdirectories under `resources/views/`:

```
resources/views/
├── dashboard.blade.php                 # Administrative dashboard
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

#### View Precedence Hierarchy

The package automatically resolves views using `RbacViewResolver`:
1. **Direct Host View (`resources/views/...`)**: If present, the application's view renders immediately.
2. **Legacy Vendor Override (`resources/views/vendor/rbac-suite/...`)**: Supported as a seamless fallback for upgraded applications.
3. **Internal Package View (`vendor/...`)**: If no host view exists, the bundled package template renders.

#### Non-Destructive Publishing & Overwrite Protection

- **Default Behavior**: Running `php artisan rbac:install` again is non-destructive. If a file already exists in `resources/views/` (such as existing host views or previously customized package views), Laravel **skips** it and will **never** silently overwrite your customizations.
- **Forced Overwrite**: To restore or replace all published files with fresh original package copies, pass the `--force` flag:
  ```bash
  php artisan rbac:install --force
  ```
  > [!CAUTION]
  > Using `--force` will replace all published files (views, routes, controllers, config...) with the default package copies. Commit your work in Git before forcing publication.

#### How to Restore Original Package Views

If you customize a host view and wish to revert back to the package default:
1. Simply delete or rename the customized file from `resources/views/` (e.g., delete `resources/views/auth/login.blade.php`).
2. The application will instantly and automatically fall back to rendering the internal package view.
3. Alternatively, re-publish that specific view using `--force`.

### 4. Customizing Models
`php artisan rbac:install` copies the full code of every package model into `app/Models/` (namespace `App\Models`), just like `php artisan make:model` would:

`Role`, `Permission`, `AuthSetting`, `AuthProviderSetting`, `PasswordRule`, `EmailLoginOtp`, `UserTwoFactor`, `UserDevice`

Edit them like any other model (relations, scopes, casts...). `rbac:install` also points the `models` list in `config/rbac-suite.php` at these copies, so the package and the copied controllers use them, and Spatie uses the copied `Role`/`Permission` too (unless you set your own classes in `config/permission.php`).

A second `rbac:install` never overwrites a model you already have; `--force` replaces it. To go back to a package model (or use another class), change its entry in `config/rbac-suite.php`:

```php
'models' => [
    'role' => App\Models\Role::class,          // the copy (set by rbac:install)
    'user_device' => App\Models\MyDevice::class, // any class of your own
    // ...
],
```

### 5. Using your own SMS / WhatsApp provider
The default SMS and WhatsApp gateways post the OTP to the gateway URL saved on the settings page. To send through another provider (Twilio, Vonage, ...), write a class that implements `Parth\LaravelRbacSuite\Contracts\OtpGateway`:

```php
namespace App\Services;

use Parth\LaravelRbacSuite\Contracts\OtpGateway;

class TwilioOtpGateway implements OtpGateway
{
    public function sendOtp(string $mobileNumber, string $otp): array
    {
        // send the message with your provider
        return ['success' => true]; // or ['success' => false, 'error' => 'provider_error']
    }
}
```

Then set it in `config/rbac-suite.php`:

```php
'gateways' => [
    'sms' => App\Services\TwilioOtpGateway::class,
    'whatsapp' => Parth\LaravelRbacSuite\Services\WhatsAppOtpGatewayService::class,
],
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
