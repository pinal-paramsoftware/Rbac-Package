# Changelog

All notable changes to `pinal-paramsoftware/laravel-rbac-suite` are listed here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the package uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

This release has breaking changes and is meant for a **fresh install**. Read [UPGRADE.md](UPGRADE.md) before moving an existing project.
The numbers (#1, #2, …) point to the entries in [ISSUES.md](ISSUES.md).

### Security
- A non-admin can no longer give anyone the `Admin` role (#1) or change an Admin's password (#2).
- 2FA secrets are stored encrypted with `APP_KEY` (#3).
- The settings routes need `auth_setting-view` (GET) or `auth_setting-edit` (POST/DELETE). The hidden permission list and the `APP_ENV=testing` bypass were removed (#4, #8).
- Raw error text is logged instead of being shown to the user (#6).
- Encrypted IDs no longer also accept plain numbers (#7).

### Changed
- The package code is the code of RABC-laravel: controllers, models, services, views, assets and routes (#45). `/` is now the home page (route `home`); the `dashboard` route, `RootRedirectController` and `VerificationController` are gone. The `Localization` middleware is copied and registered by `rbac:install`. `migrate:fresh --seed` now seeds roles, permissions and the admin user (the package `DatabaseSeeder`). The chart, `jszip` and `pdfmake` scripts the views load are now copied, and `rbac:install` loads the SMS gateway settings at boot.
- Nothing installed is named after the package (#41): controllers go to `App\Http\Controllers` (no `Rbac\` folder); there is no `config/rbac-suite.php` and no `RbacSuite` helper (the values are constants: `Role::ADMIN`, `Role::USER`, guard `web`, `MOBILE_NUMBER_REGEX`, `LoginController::otpGateway()`); `HasRbacUser` → `HasRoleAccess`, `RbacSuiteDatabaseSeeder` → `AccessControlSeeder`, the `create_rbac_*` migrations → `create_*`, the `rbac_smtp` mailer → `otp_smtp`, route `rbac.root` → `root`.
- `rbac:install` removes the package at the end (`composer remove`) (#41).
- One install command: `php artisan rbac:install` (only option: `--force`). It copies everything, migrates and seeds (#9, #11).
- `rbac:install` copies **all** code into the project with the project's namespaces (`App\Http\Controllers\Rbac`, `App\Models`, `App\Contracts`, `App\Rules`, `App\Services`, `App\Support`, `App\Traits`, `Database\Seeders`), the assets into `public/assets/`, and points `config/permission.php` at `App\Models\Role` / `Permission`. Nothing in the project refers to the package afterwards, so it can be removed with `composer remove`, like Laravel Breeze. This replaces the `rbac-suite` publish tag (#40).
- `RbacSuite` is a plain class with static methods (`Support\RbacSuite`, copied to `App\Support\RbacSuite`) instead of a facade (#40).
- Migration `down()` drops the package tables and columns directly (#40).
- `rbac:install` copies the full controllers into `app/Http/Controllers/Rbac/` and the models into `app/Models/` (#12, now all code: #40).
- Every `private` member of `LoginController` and `AuthSettingController` is now `protected` (#13).
- The user model is read in one place, `RbacSuite::userModel()` (#15).
- Controllers and models are no longer auto-detected with `class_exists()` (#16). Since #40 the code uses its classes directly, without a config list.
- All routes are in `routes/web.php`, which `rbac:install` publishes into the project. The package no longer loads a route file itself (#17).
- Settings URLs are kebab-case under `/auth-settings` instead of `/AuthPasswordSetting`. Route names are unchanged (#18).
- Database: snake_case columns in `authentication_settings` and `password_rules` (#23), `user_id` foreign keys with cascade delete (#24), and a boolean `users.is_active` (#25).
- `user_two_factor` keeps one column per meaning: `user_id`, `secret_key` and `is_enabled` (#22).
- The captcha is returned as a normal `image/png` Response (#27).
- Asset URLs are built without checking the disk (#28). Since #40 they are plain `asset('assets/...')` calls.
- Mobile numbers are checked with one international rule, `mobile_number_regex` in config (#29).
- Auth pages use the bundled Bootstrap 5 instead of Bootstrap 4 from a CDN (#30).
- The users table checks the current user's rights once, not once per row (#31).
- Every page extends `layouts.master` (#32, #40).
- After install, `/` sends guests to `/login` and logged-in users to the dashboard. The route is a plain line in `routes/web.php` (#34).

### Fixed
- Admin users can no longer be deleted (403), as in RABC-laravel (#44).
- Email OTP no longer switches the app's mailer to SMTP. It uses the SMTP saved on the settings page through its own `rbac_smtp` mailer, or the app's own mailer when none is saved (#36).
- After register, password reset, password confirm and email verify, users go to the `dashboard_route` page instead of `/`. Login, `/` and these pages all use `RbacSuite::dashboardUrl()` (#37).
- SMTP settings are read with one query. The `Schema::hasTable` / `hasColumn` checks for old column names were removed from `EmailOtpSmtpSettings` and `updateSmtpSettings`, and saving SMTP no longer copies values into `url`, `sender_id` and `template` (#39).

### Removed
- Unused assets, about 33 MB down to about 2.6 MB (TinyMCE, RTL CSS, extra icon fonts) (#10).
- The duplicate settings routes `get-email-settings`, `update-email-settings`, `test-email`, `get-sms-gateway-settings` and `update-sms-gateway-settings` (#19).
- The config keys `routes.*` (`enabled`, `file`, `prefix`, `name_prefix`, `middleware`, `auth_middleware`, `redirect_root`) and `layout` (#17, #20, #21, #32, #34).
- `RbacSuite::layout()`, `RbacSuite::getLayout()` and `RbacViewResolver::resolveLayout()` (#32).
- The static auth-settings cache and `AuthSetting::clearCache()` (#26).
- `src/Support/SmsGatewaySettings.php` and the empty `stubs/controllers` and `stubs/models` (#12, #19).
- `EmailOtpSmtpSettings::apply()` (use `mailer()` and `from()`), and the rule that refused the `log` / `array` mailers outside `APP_ENV=testing` (#36).
- The `RbacSuite` facade and alias; the helpers `rbac_view()`, `rbac_view_name()`, `rbac_asset()`, `rbac_controller()`, `rbac_model()` and `src/helpers.php`; the `@rbacAsset` directive; `RbacViewResolver`, `RbacControllerResolver`, `RbacModelResolver`, `RbacAsset`; `SchemaTracker` and its manifest table; `stubs/seeders`; the `rbac-suite::` view namespace, the `rbac-suite` publish tag and the `rbac.*` middleware aliases; the config keys `controllers`, `models`, `assets_prefix` and `load_migrations` (#40).
- `config/rbac-suite.php` and the `RbacSuite` helper class (`userModel()`, `guard()`, `dashboardUrl()`, `otpGateway()`, `adminRoleName()`, `isAdmin()`) (#41).
- User restore: the `master.user.restore` route and `UserController::restore()`. Restore always returned 404. Delete is still a soft delete, and deleted users are hidden (#35).

### Changed
- Renamed to match RABC-laravel: `UserController` → `Master/UserController`, `BaseController` → `Controller`, `DashboardController` → `HomeController` (#43).

### Added
- A theme-style `errors/404.blade.php` page and its `404-error.png` image (#42).
- A GitHub Actions workflow that runs the tests on PHP 8.2 / Laravel 11, PHP 8.3 / Laravel 12 and PHP 8.4 / Laravel 13 (#33).
- `CHANGELOG.md` and `UPGRADE.md` (#33).
- `rbac:install` runs `composer require` for the packages the copied code uses (Spatie, laravel/ui, Yajra, google2fa, bacon-qr-code), or prints the command if composer can't run (#40).
- `rbac:install` replaces Laravel's default `app/Models/User.php` with one that uses `App\Traits\HasRbacUser` and has the extra fields (`stubs/User.php`). Once it uses the trait it is kept, unless `--force` (#40).
- The SMS and WhatsApp OTP senders implement `Contracts\OtpGateway` and are set in `rbac-suite.gateways`. Use your own provider by writing a class that implements the interface and setting it there (#38).

## [1.0.6] - 2026-10-23

### Changed
- Blade views are published straight into `resources/views` and resolved there first, with the package views as the fallback (`RbacViewResolver`).

## [1.0.5] - 2026-10-22

### Added
- First public release: roles and permissions on top of `spatie/laravel-permission`, user management, and a login pipeline with captcha, email / SMS / WhatsApp OTP, Google 2FA and device authorization.

[Unreleased]: https://github.com/pinal-paramsoftware/Rbac-Package/compare/v1.0.6...HEAD
[1.0.6]: https://github.com/pinal-paramsoftware/Rbac-Package/compare/v1.0.5...v1.0.6
[1.0.5]: https://github.com/pinal-paramsoftware/Rbac-Package/releases/tag/v1.0.5
