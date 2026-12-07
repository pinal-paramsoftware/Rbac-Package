# Laravel RBAC Suite — Issue List

Audit of `pinal-paramsoftware/laravel-rbac-suite` v1.0.6, done by reading the code (2026-12-07).

**Scope:** the package is the base of a **new** Laravel project. These are intended and are **not** issues:

- Publishing views straight into `resources/views` and replacing the app's views.
- Taking over `/`, `login`, `register` and `dashboard` routes.
- Adding `SoftDeletes` to the User model.
- The seeded default admin `admin@gmail.com` / `password`.
- The package name and namespace (to be changed after completion).

**Severity:** 🔴 must fix · 🟠 should fix · 🟡 cleanup
**Status:** ⬜ open · ✅ fixed · 🔁 fixed, needs retest

---

## A. Security

| # | Sev | Status | Issue | Where |
|---|---|---|---|---|
| 1 | 🔴 | ✅ fixed | A user with `user-edit` can give any non-admin user the `Admin` role, including themselves. The rule `exists:roles,name` allows Admin. | `src/Http/Controllers/UserController.php:358` |
| 2 | 🔴 | ✅ fixed | A user with `user-password-change` can reset the Admin's password. Nothing checks if the target is Admin. | `src/Http/Controllers/UserController.php:507` |
| 3 | 🔴 | ✅ fixed | 2FA secrets are stored as plain text in `user_two_factor.secret_key`. Anyone who can read the database can generate valid codes. | `src/Models/UserTwoFactor.php` |
| 4 | 🟠 | ✅ fixed | The settings screens check permissions with a hidden list of four guessed names (`auth_setting-edit`, `auth_setting-view`, `manage-auth-settings`, `auth-settings`). The routes have no `can:` middleware. | `src/Http/Controllers/AuthSettingController.php:1693`, `routes/rbac.php` |
| 5 | 🟠 | ❎ not an issue (Laravel `Auth::login()` already regenerates the session ID: `SessionGuard::updateSession()`) | The session ID is not regenerated when the user is finally logged in after the OTP / 2FA steps. | `src/Http/Controllers/Auth/LoginController.php:1791` |
| 6 | 🟠 | ✅ fixed | Raw error text (`$e->getMessage()`) is returned to the user and can leak database and SMTP details. | `UserController`, `AuthSettingController` |
| 7 | 🟠 | ✅ fixed | "Encrypted" IDs also accept plain numbers, so the encryption does nothing. | `src/Traits/ResolvesEncryptedId.php` |
| 8 | 🟡 | ✅ fixed (removed with #4) | The settings permission check is skipped when `APP_ENV=testing`. | `src/Http/Controllers/AuthSettingController.php:1670` |

## B. Installation

| # | Sev | Status | Issue | Where |
|---|---|---|---|---|
| 9 | 🔴 | ✅ fixed | Too many ways to install: 14 installer options plus 10 `vendor:publish` tags. It should be one command, `php artisan rbac:install`, that publishes everything, migrates and seeds. | `src/Console/Commands/InstallCommand.php`, `src/RbacSuiteServiceProvider.php` |
| 10 | 🟠 | ✅ fixed | Assets are 33 MB, including all of TinyMCE, which no screen uses, plus RTL CSS and several icon fonts. | `resources/assets` |
| 11 | 🟡 | ✅ fixed (removed with #9) | `--with-migrations` and `--publish-migrations` do the same thing. Some `--publish-*` flags are silently ignored when `--publish` is also given. | `InstallCommand.php` |

## C. Controllers stuck in vendor

| # | Sev | Status | Issue | Where |
|---|---|---|---|---|
| 12 | 🔴 | ⬜ | The published controllers and models are empty 13-line shells that extend the vendor class. All the real code stays in vendor and can't be edited in the project. | `stubs/controllers`, `stubs/models` |
| 13 | 🔴 | ⬜ | Most of the login logic is `private`, so a child class can't override it. | `LoginController.php` |
| 14 | 🟠 | ⬜ | LoginController is one 1,942-line class covering login, captcha, email, SMS and WhatsApp OTP, 2FA and device checks. AuthSettingController is 1,731 lines. | `src/Http/Controllers` |
| 15 | 🟠 | ⬜ | `config('rbac-suite.user_model')` is repeated in about 10 places instead of using `RbacSuite::userModel()` once. | controllers |
| 16 | 🟡 | ⬜ | The package auto-detects app classes with `class_exists()` in `register()`, which makes it unclear which class is actually used. | `RbacControllerResolver`, `RbacModelResolver` |

## D. Routes

| # | Sev | Status | Issue | Where |
|---|---|---|---|---|
| 17 | 🟠 | ⬜ | Routes can load from four places (config path, `routes/rbac.php`, package `rbac.php`, package `web.php`), so it is hard to know which is active. | `RbacSuiteServiceProvider::registerRoutes()` |
| 18 | 🟠 | ⬜ | URLs mix naming styles: `/AuthPasswordSetting/GetSmtpSettings` next to `/master/user`. They should all be kebab-case. | `routes/rbac.php` |
| 19 | 🟠 | ⬜ | Duplicate routes: `GetEmailSettings` = `GetSmtpSettings`, `TestEmail` = `SendTestEmail`, and `SmsGateway` = `MobileOtpGateway`. | `routes/rbac.php` |
| 20 | 🟠 | ⬜ | The `name_prefix` config breaks the package's own views, which hard-code `route('login')` and `route('dashboard')`. | `resources/views` |
| 21 | 🟡 | ⬜ | The `routes.auth_middleware` config is never used. | `config/rbac-suite.php` |

## E. Database

| # | Sev | Status | Issue | Where |
|---|---|---|---|---|
| 22 | 🔴 | ⬜ | `user_two_factor` has duplicate columns: `emp_id`/`user_id`, `secret_key`/`google2fa_secret`, `is_enabled`/`google2fa_enabled`. Login reads `emp_id`, but the model relationship uses `user_id`. | `database/migrations/..._000007_...` |
| 23 | 🟠 | ⬜ | Column names mix PascalCase and snake_case (`AuthCode`, `IsActive`, `CreatedOn` next to `created_at`). Some tables have both `CreatedOn` and `created_at`. | migrations 000003–000005 |
| 24 | 🟠 | ⬜ | There are no foreign keys or unique indexes on `user_id` columns, and they are `integer` instead of `unsignedBigInteger`. | migrations 000006–000008 |
| 25 | 🟠 | ⬜ | `users.is_active` is a 1-character string (`'0'`/`'1'`) instead of a boolean. | migration 000002, `HasRbacUser` |

## F. Code quality and performance

| # | Sev | Status | Issue | Where |
|---|---|---|---|---|
| 26 | 🟠 | ⬜ | Auth settings are cached in a `static` array, so on Octane or queue workers changed settings are never picked up. | `LoginController::$authSettingsCache` |
| 27 | 🟠 | ⬜ | The captcha image uses `header()` and `imagepng()` and prints directly instead of returning a Laravel Response. | `LoginController::generateCaptcha()` |
| 28 | 🟠 | ⬜ | `rbac_asset()` checks the disk up to 3 times for every asset on every page. | `src/Support/RbacAsset.php` |
| 29 | 🟠 | ⬜ | The mobile number check only accepts Indian numbers (`+91`, starting with 6–9). | `UserController`, `RegisterController` |
| 30 | 🟠 | ⬜ | The views mix Bootstrap 4.5 and 4.6 from a CDN with the bundled Bootstrap 5, so styling breaks. | `resources/views/auth/*` |
| 31 | 🟡 | ⬜ | The users table runs an `isAdmin()` check on every row. | `UserController::index()` |
| 32 | 🟡 | ⬜ | `dashboard.blade.php` uses `RbacSuite::getLayout()` while the other views use `rbac_view_name()`. | `resources/views/dashboard.blade.php` |

## G. Package metadata

| # | Sev | Status | Issue | Where |
|---|---|---|---|---|
| 33 | 🟡 | ⬜ | There is no CI workflow, no CHANGELOG and no UPGRADE guide. | repo root |

---

## Testing in a fresh Laravel project

Add any new problem you find to section H below, with the steps to reproduce it.

### 1. Install
- [ ] `composer create-project laravel/laravel rbac-test` (Laravel 11, 12 and 13 if possible)
- [ ] Set the database in `.env`
- [ ] `composer require pinal-paramsoftware/laravel-rbac-suite` (or a local path repository)
- [ ] `php artisan rbac:install`: no errors or warnings
- [ ] Add `HasRbacUser` to `app/Models/User.php`
- [ ] `php artisan route:list`: no duplicate or broken routes
- [ ] `php artisan optimize` and `php artisan route:cache`: no errors
- [ ] Run the install a second time: nothing breaks and no duplicate rows appear

### 2. Login
- [ ] `/` redirects to `/login`
- [ ] Captcha shows, refreshes and rejects a wrong answer
- [ ] Wrong password shows an error, and repeated failures are rate-limited
- [ ] An inactive user cannot log in
- [ ] Logout works
- [ ] Password reset email works
- [ ] Registration works when enabled and is blocked when disabled

### 3. Each verification step (turn on one at a time, then all together)
- [ ] Email OTP: send, resend cooldown, wrong code, expired code, max attempts
- [ ] Mobile OTP
- [ ] WhatsApp OTP
- [ ] Google Authenticator: first-time QR setup, then the code; an old code can't be reused
- [ ] Device / MAC authorization
- [ ] Opening `/dashboard` directly halfway through the steps is blocked

### 4. Roles, permissions and users
- [ ] Create, edit and delete a role. The Admin role can't be deleted, and a role in use can't be deleted.
- [ ] Create, edit and delete a permission
- [ ] Create a user with a limited role: they see only the menus and pages allowed to them
- [ ] Limited user: opening the URL of a page they aren't allowed to see returns 403
- [ ] Limited user: can't make themselves Admin (issue 1)
- [ ] Limited user: can't change the Admin's password (issue 2)
- [ ] Limited user: can't open or change the auth settings (issue 4)
- [ ] User list: search, status toggle, soft delete and restore

### 5. Auth settings screen
- [ ] Each tab loads and saves (SMTP, SMS, WhatsApp, captcha, 2FA, password rules, registration, devices)
- [ ] The test email sends
- [ ] Password rules apply on register, on password reset and when an admin changes a password

### 6. Customization
- [ ] Edit a published view: the change shows
- [ ] Edit a published controller: the change takes effect (issue 12)
- [ ] Edit `routes/rbac.php`: the change takes effect
- [ ] Edit a published seeder and re-seed

### 7. General
- [ ] No errors in `storage/logs/laravel.log` after every step
- [ ] No errors in the browser console, and no broken CSS, JS or images
- [ ] The layout works on mobile
- [ ] `php artisan migrate:rollback` then `migrate` again works

---

## H. New issues found during testing

Tested in a fresh Laravel 13 project (`C:\vishvesh\rbac-test`) on 2026-12-07. The install, the 11 migrations, publishing and `php artisan optimize` all worked.

| # | Sev | Status | Issue | Steps to reproduce |
|---|---|---|---|---|
| 34 | 🟠 | ⬜ | `/` still shows Laravel's welcome page after install, not the login page as the README says. The installer only prints a notice and leaves `Route::get('/')` in `routes/web.php`. | Fresh install, open `/`: 200 with title "Laravel". |
| 27 | 🟠 | ✔ confirmed | Confirmed at runtime: `/captcha` returns PNG bytes with `Content-Type: text/html`. | `curl -I /captcha` |

Found by running the RABC-laravel test suite against the package code (branch `vishvesh/fix-the-package-code`):

| # | Sev | Status | Issue | Steps to reproduce |
|---|---|---|---|---|
| 35 | 🔴 | ⬜ | **Restoring a deleted user never works.** `restore()` checks `method_exists($userClass, 'onlyTrashed')`, which is always false: `onlyTrashed` is a query macro from `SoftDeletingScope`, not a model method. Every restore returns 404 "Restore not supported on this model". `show()` has the same bug with `withTrashed`, and `index()` never loads deleted users or `deleted_at`. So the whole soft-delete/restore feature is dead. | Delete a user, then `POST master/user/{id}/restore` returns 404. `UserController.php:474`, `:275`, `:38` |
| 36 | 🔴 | ⬜ | **Email OTP overrides the app's mailer.** `EmailOtpSmtpSettings::apply()` always sets `mail.default = 'smtp'`. Apps using SES, Mailgun, Postmark, sendmail, `log` or `array` (tests) are switched to SMTP, so the Mailgun/sendmail checks in `EmailOtpMailConfiguration::validate()` can never run. When SMTP isn't set in the DB, email-OTP login fails and returns to `/login`. The override also stays for the rest of the request, so any other mail sent afterwards goes through SMTP too. | Set `MAIL_MAILER=log` (or `array` in tests), enable Email OTP, log in: you are sent back to `/login`. 14 tests fail on this. `src/Support/EmailOtpSmtpSettings.php:108` |
| 37 | 🟠 | ⬜ | **Redirect after register, password reset, confirm or verify points to a route that doesn't exist.** The Register, ResetPassword, ConfirmPassword and Verification controllers use `config('rbac-suite.routes.home', 'home')`, but the config has no `routes.home` key and the package's route is named `dashboard`. They all fall back to `/`, which costs an extra redirect, and setting the home page isn't documented. | Register a user: redirected to `/` instead of `/dashboard`. |
| 38 | 🟡 | ⬜ | The SMS and WhatsApp gateways are resolved with `app(ConcreteClass::class)`, with no interface or config key. A project can only swap the provider by binding over the package's class, and that isn't documented. | `LoginController.php:1660`, `:1684` |
| 39 | 🟡 | ⬜ | `EmailOtpSmtpSettings::resolve()` runs `Schema::hasTable` plus 5 `Schema::hasColumn` calls on every call (each login and each settings page) to support old column names. | `src/Support/EmailOtpSmtpSettings.php:36-53` |

## I. Found in the RABC-laravel project (not the package)

`C:\vishvesh\RABC-laravel` is the original app the package was taken from. It cannot be used to test the package.

| # | Sev | Status | Issue |
|---|---|---|---|
| P1 | 🔴 | ✔ fixed on branch (duplicate routes removed from `web.php`; 79 routes now run package code) | 80 of its 88 routes run the app's own older controllers in `app/Http/Controllers`. Its `routes/web.php` overrides the package routes. Only `dashboard` and the 3 email-verify routes run package code. |
| P2 | 🟠 | ⬜ | The app's copies of the controllers differ from the package by 62–140 lines each (Login, AuthSetting, Role, Permission, User), so there are two versions of the same code. |
| P3 | 🟠 | ✔ fixed on branch (now `composer require` via a path repository) | The package is loaded through an `autoload` path in `composer.json` instead of `composer require`, so its dependencies and auto-discovery are never tested. |
| P4 | 🟠 | ➜ see P10 | 33 of 310 tests fail. Most call settings endpoints without logging in and get 302/401, because they relied on the testing bypass (issue 8). |
| P5 | 🔴 | ⬜ | The `/clear` route has no login check, so anyone can clear the cache and rebuild the config cache. |
| P7 | 🔴 | ⬜ | The project's composer packages have **32 known security advisories**: 18 in `laravel/framework` v13.37.0 and the rest in `symfony/*`. Run `composer audit`, then `composer update`. |
| P8 | 🟠 | ✔ fixed on branch | The project's 17 old RBAC migrations re-create the same tables as the package migrations, so `migrate:fresh` and every test (309/310) fail with "table authentication_settings already exists". Moved to `database/migrations_replaced_by_package/`; the schema was checked and is identical. |
| P9 | 🟠 | ⬜ | Old copies of the package classes still exist in the app (`App\Http\Controllers\Auth\LoginController`, `App\Models\AuthSetting`, `App\Services\*Gateway*`, the old settings/role/user controllers). No route uses them now, but the tests and `HomeController` still do. Delete them once the tests are updated. |
| P10 | 🟠 | ⬜ | **Stale tests (97 fail when run against the package).** Out of 310: 213 pass. The failures are not package bugs except the 14 email-OTP (#36) and 1 restore (#35) failures. The rest: 33 call settings endpoints without logging in (old testing bypass); 23 use `route('home')`, which no longer exists (package uses `dashboard`); 15 mock `App\Services\*` instead of `Parth\LaravelRbacSuite\Services\*` (they pass once the right class is mocked); 7 expect redirect `/index` after register (#37); 1 uses the old `LoginController` cache; 1 `ExampleTest` expects 200 on `/`, which now redirects. |
| P6 | 🟡 | ⬜ | Junk files committed to git: `gatherMiddleware())`, `getMiddlewareGroups()))`, `getMiddlewareGroups()[web])` and `toArray())` (from a mistyped command), `rbac_app` (SQLite database), `rbac_app.sql` (database dump, may contain users and password hashes) and `releases/parth-laravel-rbac-suite-v1.0.0.zip` (14 MB). |
