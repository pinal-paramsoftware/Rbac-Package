# Upgrade guide

## From 1.0.x to the next release

The next release is built for a **fresh install**. It ships no migrations that change an existing database, so there is no automatic upgrade.

**Recommended path:** install the new version in a fresh Laravel project (or on a fresh database), run `php artisan rbac:install`, and then move your own changes and data across.

If you upgrade an existing project instead, go through every item below.

### 1. Install and publishing
- Use `php artisan rbac:install`. The old flags (`--with-migrations`, `--publish-*`, …) are gone; only `--force` is left.
- There are no publish tags any more. `rbac:install` copies all code into your project with your namespaces: controllers into `app/Http/Controllers/` (was `app/Http/Controllers/Rbac/` before #41), models into `app/Models/`, the contracts, rules, services, support classes and traits into `app/Contracts|Rules|Services|Support|Traits/`, the assets into `public/assets/` (was `public/vendor/rbac-suite/`). If you kept the old 13-line shell classes, replace them with the new copies.
- After install nothing refers to the package, and install runs `composer remove pinal-paramsoftware/laravel-rbac-suite` itself as the last step. Install adds the packages the code needs (Spatie, laravel/ui, Yajra, google2fa, bacon-qr-code) to your `composer.json`.
- `config/permission.php` must point at `App\Models\Role` and `App\Models\Permission`; install does this when it publishes Spatie's config.

### 2. Routes
- All routes now live in your project's `routes/web.php`. The package does not load `routes/rbac.php` any more. Copy the routes from the package `routes/web.php` into yours and delete `routes/rbac.php`.
- The settings URLs moved from `/AuthPasswordSetting/...` (PascalCase) to `/auth-settings/...` (kebab-case), for example `/auth-settings/get-smtp-settings`. Route **names** did not change, so `route('getSmtpSettings')` still works. Update any hard-coded URL, bookmark or JavaScript.
- These duplicate routes were removed; use the route on the right:

  | Removed | Use instead |
  |---|---|
  | `get-email-settings` | `get-smtp-settings` |
  | `update-email-settings` | `update-smtp-settings` |
  | `test-email` | `send-test-email` |
  | `get-sms-gateway-settings` | `get-mobile-otp-gateway-settings` |
  | `update-sms-gateway-settings` | `update-mobile-otp-gateway-settings` |

- Settings pages need the `auth_setting-view` permission to read and `auth_setting-edit` to save.
- `POST master/user/{user}/restore` (`master.user.restore`) was removed. It always returned 404. Deleting a user is still a soft delete.

### 3. Config (`config/rbac-suite.php`)
The whole file is removed (#41): delete it from your project and see 3b for what replaces each value. Before that, these keys were already removed:
- `layout` and the whole `routes` block (`enabled`, `file`, `prefix`, `name_prefix`, `middleware`, `auth_middleware`, `redirect_root`). To stop `/` redirecting, remove the `Route::get('/', …)` line from `routes/web.php`. To change middleware, edit the `Route::middleware(['auth'])` group in `routes/web.php`.
- Also removed: the `controllers` and `models` lists, `assets_prefix` (`RBAC_ASSETS_PREFIX`) and `load_migrations`. The copied code uses its classes directly. The brand logos are now `/assets/images/...`.

### 3b. No package names in the project (#41)
- `config/rbac-suite.php` and `App\Support\RbacSuite` are gone. Use instead:

  | Before | After |
  |---|---|
  | `config('rbac-suite.roles.admin_name')` / `RbacSuite::adminRoleName()` | `Role::ADMIN` (`'Admin'`) |
  | `config('rbac-suite.roles.default_user_role')` | `Role::USER` (`'User'`) |
  | `config('rbac-suite.guard')` / `RbacSuite::guard()` | `'web'` |
  | `config('rbac-suite.user_model')` / `RbacSuite::userModel()` | `App\Models\User` |
  | `RbacSuite::dashboardUrl()` / `routes.dashboard_route` | `route('dashboard')` |
  | `config('rbac-suite.mobile_number_regex')` | `MOBILE_NUMBER_REGEX` constant in `LoginController`, `RegisterController`, `UserController` |
  | `rbac-suite.gateways` / `RbacSuite::otpGateway()` | `LoginController::otpGateway()` |
  | `config('rbac-suite.tables.*')` | `protected $table` in each model |
  | `rbac-suite.brand.name` | `config('app.name')` |

- Renamed: `HasRbacUser` → `HasRoleAccess` (update `app/Models/User.php`), `RbacSuiteDatabaseSeeder` → `AccessControlSeeder`, mailer `rbac_smtp` → `otp_smtp`, route name `rbac.root` → `root`, migrations `*_create_rbac_*` / `add_rbac_columns_to_users_table` → `*_create_*` / `add_access_columns_to_users_table` (on an existing database, rename the rows in the `migrations` table too).

### 4. Database
Write your own migration for these changes, or start from a fresh database.

| Table | Change |
|---|---|
| `authentication_settings` | `AuthSettingId` → `id`, `AuthCode` → `auth_code`, `AuthName` → `auth_name`, `IsEnabled` → `is_enabled`, `IsActive` → `is_active`, `OTPAttempt` / `OTPResetTime` / `OTPExpiryTime` → `otp_attempt` / `otp_reset_time` / `otp_expiry_time`, `CreatedOn` / `UpdatedOn` → `created_at` / `updated_at`; `DeletionDate` and `UserId` dropped |
| `password_rules` | `RuleId` → `id`, `RuleCode` / `RuleName` / `RuleValue` → `rule_code` / `rule_name` / `rule_value`, `IsEnabled` → `is_enabled`, `IsActive` → `is_active`; `CreatedOn` / `UpdatedOn` dropped (Laravel `created_at` / `updated_at` are used) |
| `user_two_factor` | `emp_id`, `google2fa_secret` and `google2fa_enabled` dropped (keep `user_id`, `secret_key`, `is_enabled`); `user_id` is a unique foreign key; `secret_key` is `text` and **encrypted**, so existing plain-text secrets must be encrypted or users must set up 2FA again |
| `email_login_otp` | `emp_id` → `user_id`, foreign key with cascade delete |
| `user_devices` | `user_id` is always a foreign key with cascade delete |
| `users` | `is_active` is a `boolean` (was `string(1)`) |

### 5. Code that calls the package
- `RbacSuite::layout()`, `RbacSuite::getLayout()` and `RbacViewResolver::resolveLayout()` were removed. Pages use `@extends('layouts.master')`; edit `resources/views/layouts/master.blade.php` to change the layout.
- `AuthSetting::clearCache()` and `LoginController::resetSettingsCache()` were removed. Settings are read from the database each time, so there is nothing to clear.
- `getUserModelClass()` / `getUserClass()` on the controllers were removed. Use `RbacSuite::userModel()`.
- `EmailOtpSmtpSettings::apply()` was removed: it overwrote `mail.default` and `mail.from`. Send with `Mail::mailer(EmailOtpSmtpSettings::mailer())` and take the sender from `EmailOtpSmtpSettings::from()`. Email OTP now uses your app's mailer when no SMTP is saved on the settings page.
- `is_active` is now `true` / `false`. Replace checks such as `$user->is_active === '1'` with `$user->is_active`.
- Mobile numbers accept international numbers by default. To allow only one country, set `mobile_number_regex`.
- Views that you published earlier still load Bootstrap 4 from a CDN. Copy the views again with `rbac:install --force`, or move your changes onto the new Bootstrap 5 views.

### 6. Package APIs that are gone (the code is now yours)

| Removed | Use instead |
|---|---|
| `RbacSuite` facade and alias (`Parth\LaravelRbacSuite\Facades\RbacSuite`) | `App\Support\RbacSuite`, a class with static methods: `RbacSuite::userModel()`, `guard()`, `dashboardUrl()`, `isAdmin()`, `adminRoleName()`, `otpGateway()` |
| `rbac_view('x')`, `rbac_view_name('x')` | `view('x')`, `'x'` |
| `rbac_asset('css/app.css')`, `@rbacAsset` | `asset('assets/css/app.css')` |
| `rbac_controller()`, `rbac_model()`, `RbacSuite::controller()` / `model()` / `view()` | The class itself, for example `App\Models\Role::class` |
| `RbacViewResolver`, `RbacControllerResolver`, `RbacModelResolver` | Nothing: views have plain names and classes are used directly |
| `SchemaTracker` and its `rbac_schema_manifest` table | Nothing: migration `down()` drops the tables and columns it adds |
| The `rbac-suite::` view namespace and the `rbac.*` middleware aliases | Plain view names; the middleware in `routes/web.php` |
| `Parth\LaravelRbacSuite\...` classes in your code | The copies under `App\...` and `Database\Seeders\...` |
