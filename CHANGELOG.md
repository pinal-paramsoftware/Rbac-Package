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
- One install command: `php artisan rbac:install` (only option: `--force`). It publishes everything, migrates and seeds (#9, #11).
- One publish tag, `rbac-suite`, replaces the nine `rbac-suite-*` tags (#9).
- `rbac:install` copies the full controllers into `app/Http/Controllers/Rbac/` and the models into `app/Models/` (#12).
- Every `private` member of `LoginController` and `AuthSettingController` is now `protected` (#13).
- The user model is read in one place, `RbacSuite::userModel()` (#15).
- Controllers and models are listed in `config/rbac-suite.php`. Nothing is auto-detected with `class_exists()` (#16).
- All routes are in `routes/web.php`, which `rbac:install` publishes into the project. The package no longer loads a route file itself (#17).
- Settings URLs are kebab-case under `/auth-settings` instead of `/AuthPasswordSetting`. Route names are unchanged (#18).
- Database: snake_case columns in `authentication_settings` and `password_rules` (#23), `user_id` foreign keys with cascade delete (#24), and a boolean `users.is_active` (#25).
- `user_two_factor` keeps one column per meaning: `user_id`, `secret_key` and `is_enabled` (#22).
- The captcha is returned as a normal `image/png` Response (#27).
- `rbac_asset()` builds URLs from `assets_prefix` without checking the disk (#28).
- Mobile numbers are checked with one international rule, `mobile_number_regex` in config (#29).
- Auth pages use the bundled Bootstrap 5 instead of Bootstrap 4 from a CDN (#30).
- The users table checks the current user's rights once, not once per row (#31).
- Every page extends `rbac_view_name('layouts.master')` (#32).
- After install, `/` sends guests to `/login` and logged-in users to the dashboard. The route is a plain line in `routes/web.php` (#34).

### Fixed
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
- User restore: the `master.user.restore` route and `UserController::restore()`. Restore always returned 404. Delete is still a soft delete, and deleted users are hidden (#35).

### Added
- A GitHub Actions workflow that runs the tests on PHP 8.2 / Laravel 11, PHP 8.3 / Laravel 12 and PHP 8.4 / Laravel 13 (#33).
- `CHANGELOG.md` and `UPGRADE.md` (#33).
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
