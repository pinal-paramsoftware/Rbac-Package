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
| 12 | 🔴 | ✅ | The published controllers and models are empty 13-line shells that extend the vendor class. All the real code stays in vendor and can't be edited in the project. | `stubs/controllers`, `stubs/models` |
| 13 | 🔴 | ✅ | Most of the login logic is `private`, so a child class can't override it. | `LoginController.php` |
| 14 | 🟠 | ⬜ | LoginController is one 1,942-line class covering login, captcha, email, SMS and WhatsApp OTP, 2FA and device checks. AuthSettingController is 1,731 lines. | `src/Http/Controllers` |
| 15 | 🟠 | ✅ | `config('rbac-suite.user_model')` is repeated in about 10 places instead of using `RbacSuite::userModel()` once. | controllers |
| 16 | 🟡 | ✅ | The package auto-detects app classes with `class_exists()` in `register()`, which makes it unclear which class is actually used. | `RbacControllerResolver`, `RbacModelResolver` |

## D. Routes

| # | Sev | Status | Issue | Where |
|---|---|---|---|---|
| 17 | 🟠 | ✅ | Routes can load from four places (config path, `routes/rbac.php`, package `rbac.php`, package `web.php`), so it is hard to know which is active. | `RbacSuiteServiceProvider::registerRoutes()` |
| 18 | 🟠 | ✅ | URLs mix naming styles: `/AuthPasswordSetting/GetSmtpSettings` next to `/master/user`. They should all be kebab-case. | `routes/web.php` |
| 19 | 🟠 | ✅ | Duplicate routes: `GetEmailSettings` = `GetSmtpSettings`, `TestEmail` = `SendTestEmail`, and `SmsGateway` = `MobileOtpGateway`. | `routes/web.php` |
| 20 | 🟠 | ✅ | The `name_prefix` config breaks the package's own views, which hard-code `route('login')` and `route('dashboard')`. | `resources/views` |
| 21 | 🟡 | ✅ | The `routes.auth_middleware` config is never used. | `config/rbac-suite.php` |

## E. Database

| # | Sev | Status | Issue | Where |
|---|---|---|---|---|
| 22 | 🔴 | ✅ | `user_two_factor` has duplicate columns: `emp_id`/`user_id`, `secret_key`/`google2fa_secret`, `is_enabled`/`google2fa_enabled`. Login reads `emp_id`, but the model relationship uses `user_id`. | `database/migrations/..._000007_...` |
| 23 | 🟠 | ✅ | Column names mix PascalCase and snake_case (`AuthCode`, `IsActive`, `CreatedOn` next to `created_at`). Some tables have both `CreatedOn` and `created_at`. | migrations 000003–000005 |
| 24 | 🟠 | ✅ | There are no foreign keys or unique indexes on `user_id` columns, and they are `integer` instead of `unsignedBigInteger`. | migrations 000006–000008 |
| 25 | 🟠 | ✅ | `users.is_active` is a 1-character string (`'0'`/`'1'`) instead of a boolean. | migration 000002, `HasRbacUser` |

## F. Code quality and performance

| # | Sev | Status | Issue | Where |
|---|---|---|---|---|
| 26 | 🟠 | ✅ | Auth settings are cached in a `static` array, so on Octane or queue workers changed settings are never picked up. | `LoginController::$authSettingsCache` |
| 27 | 🟠 | ✅ | The captcha image uses `header()` and `imagepng()` and prints directly instead of returning a Laravel Response. | `LoginController::generateCaptcha()` |
| 28 | 🟠 | ✅ | `rbac_asset()` checks the disk up to 3 times for every asset on every page. | `src/Support/RbacAsset.php` |
| 29 | 🟠 | ✅ | The mobile number check only accepts Indian numbers (`+91`, starting with 6–9). | `UserController`, `RegisterController` |
| 30 | 🟠 | ✅ | The views mix Bootstrap 4.5 and 4.6 from a CDN with the bundled Bootstrap 5, so styling breaks. | `resources/views/auth/*` |
| 31 | 🟡 | ✅ | The users table runs an `isAdmin()` check on every row. | `UserController::index()` |
| 32 | 🟡 | ✅ | `dashboard.blade.php` uses `RbacSuite::getLayout()` while the other views use `rbac_view_name()`. | `resources/views/dashboard.blade.php` |

## G. Package metadata

| # | Sev | Status | Issue | Where |
|---|---|---|---|---|
| 33 | 🟡 | ✅ | There is no CI workflow, no CHANGELOG and no UPGRADE guide. | repo root |

---

## ✅ Fix log: what changed for each solved issue

Each entry gives the **problem**, **what changed** in the package, and **how it was checked**.
All fixes are package-only and target a fresh install (no upgrade migrations).

### #1: Non-admin could give the Admin role (🔴)
- **Problem:** a user with `user-edit` could pick `Admin` in the role dropdown for any user, including themselves, because the rule `exists:roles,name` allowed it.
- **What changed** (`UserController`):
  - Non-admins no longer see `Admin` in the role dropdown on create and edit.
  - `store` / `update` reject role `Admin` from a non-admin with "Only Admin can assign the Admin role."
  - Non-admins get 403 when they try to edit an Admin account.
- **Checked** (`UserRoleEscalationTest`): a non-admin is rejected when assigning Admin (to self or others), and an Admin can still assign it.

### #2: Non-admin could reset the Admin's password (🔴)
- **Problem:** `user-password-change` allowed changing anyone's password, including the Admin's.
- **What changed:**
  - The change-password action returns 403 "Only Admin can change an Admin password." when the target is Admin and the actor is not.
  - On an Admin's row in the users list, the Edit / Change Password buttons are hidden from non-admins.
- **Checked** (`UserRoleEscalationTest`): a non-admin gets 403 for the Admin target and can still change a normal user's password.

### #3: 2FA secrets stored as plain text (🔴)
- **Problem:** `user_two_factor.secret_key` was plain text, so anyone with database read access could generate valid 2FA codes.
- **What changed:**
  - `UserTwoFactor` casts `secret_key` and `google2fa_secret` as `encrypted` (uses `APP_KEY`).
  - The migration columns became `text`, because encrypted values are longer than 100 characters.

### #4: Settings permission was a hidden list of guessed names (🟠)
- **Problem:** the settings screens checked four guessed permission names inside the controller. The routes had no permission at all.
- **What changed:**
  - The hidden check was removed from `AuthSettingController`.
  - In `routes/rbac.php`, every GET under `/AuthPasswordSetting` needs `can:auth_setting-view`, and every POST/DELETE needs `can:auth_setting-edit`.
- **Checked** (scratchpad `AuthSettingsPermissionTest`, 6 tests):
  - Without the permission: 403.
  - View-only: can read but not save.
  - Edit: can save.

### #5: Session ID not regenerated (🟠): ❎ not an issue
- Laravel's `Auth::login()` already regenerates the session ID (`SessionGuard::updateSession()`). Nothing to change.

### #6: Raw error text shown to the user (🟠)
- **Problem:** `$e->getMessage()` was returned to the browser and could leak database or SMTP details.
- **What changed** (`UserController`, `AuthSettingController`):
  - The real error is written to the log (`Log::error`).
  - The user sees a simple message such as "Failed to create user. Please try again."
- **Checked** (`ErrorMessageLeakTest`): the forced database error text is not in the response but is in the log.

### #7: "Encrypted" IDs also accepted plain numbers (🟠)
- **Problem:** `/roles/5/edit` worked as well as the encrypted ID, so encrypting the IDs protected nothing.
- **What changed:**
  - `ResolvesEncryptedId` no longer accepts numeric IDs: they give 404.
  - The users list builds every URL (edit, password, toggle, delete) with `Crypt::encrypt($user->id)`.
- **Checked** (`EncryptedIdTest`): a plain number gives 404 and an encrypted ID works.

### #8: Permission check skipped when `APP_ENV=testing` (🟡)
- **Problem:** the settings permission check was skipped in the testing environment.
- **What changed:** the bypass was removed together with the hidden check in #4. Permissions are now on the routes in every environment.

### #9: Too many ways to install (🔴)
- **Problem:** there were 14 installer options plus 10 `vendor:publish` tags, and it was unclear which ones were needed.
- **What changed:**
  - `php artisan rbac:install` is the only way to install. It publishes everything (config, routes, views, assets, migrations, seeders), copies the controllers and models, migrates and seeds.
  - The only option is `--force`, which overwrites files that were already published.
  - The 9 tags (`rbac-suite-config`, `-controllers`, `-models`, `-views`, `-routes`, `-migrations`, `-seeders`, `-assets`, `-all`) became one tag, `rbac-suite`.

### #10: 33 MB of assets (🟠)
- **Problem:** the assets folder included all of TinyMCE, which no screen used, plus RTL CSS, several icon fonts and unused images.
- **What changed:** the unused files were removed (465 files). `resources/assets` went from about 33 MB to about 2.6 MB.

### #11: Duplicate / ignored install flags (🟡)
- **Problem:** `--with-migrations` and `--publish-migrations` did the same thing, and some `--publish-*` flags were silently ignored.
- **What changed:** the flags were removed together with #9. Only `--force` is left.

### #12: Published controllers and models were empty shells (🔴)
- **Problem:** the published files were 13-line classes that only extended the vendor class. All the real code stayed in `vendor/` and could not be edited.
- **What changed:**
  - `rbac:install` copies the **full code** of every controller into `app/Http/Controllers/Rbac/` (and `Rbac/Auth/`) and every model into `app/Models/`. Only the namespace changes, and the copied controllers import `App\Models\...`.
  - The `stubs/controllers` and `stubs/models` shells were deleted.
  - Package internals (services, settings classes, password rule, `HasRbacUser` relations) use the active model through `RbacModelResolver`.
  - Spatie is pointed at the copied `Role` / `Permission` (`setRoleClass` / `setPermissionClass`), unless the project set its own classes in `config/permission.php`.
  - `RoleController`, `PermissionController` and `UserController` import the package `Role` / `Permission`, not Spatie's, so the copies use `App\Models\Role` and `App\Models\Permission`.
- **Checked** (`PublishedControllersTest`, `PublishedModelsTest`):
  - The copies are full code and pass `php -l`.
  - The copies are what runs: the login, dashboard, roles, users and settings screens all work through them.
  - A second install keeps project edits, and `--force` overwrites them.

### #13: Login logic was `private` (🔴)
- **Problem:** a child class could not override any login step (captcha, OTP, 2FA, …).
- **What changed:**
  - Every `private` member of `LoginController` (44) and `AuthSettingController` (3) is now `protected`.
  - The constants are read with `static::` (16 places), so a child class can override them too.
- **Checked** (`ProtectedLoginTest`):
  - No private members are left.
  - A child class that overrides `validateCaptchaResponse()` is really used: login works with a wrong captcha.

### #14: LoginController / AuthSettingController are very long (🟠): ⬜ left as is on purpose
- Not treated as a problem. The trait split that was tried was fully reverted.

### #15: `config('rbac-suite.user_model')` repeated everywhere (🟠)
- **Problem:** 16 places read the setting themselves, each with a different fallback (`App\Models\User`, `static::class`, `null`, or the auth provider model). So the login screen and the seeder could pick different user classes.
- **What changed:**
  - `RbacSuite::userModel()` is the **only** place that reads it. Order: setting → `auth.providers.users.model` → `App\Models\User`.
  - Every other place calls `RbacSuite::userModel()`: the controllers, `UserDevice`, `UserTwoFactor`, `HasRbacUser`, `InstallCommand`, the 2 migrations and `DefaultAdminUserSeeder`.
  - The controller helper methods `getUserModelClass()` / `getUserClass()` were removed.
- **Checked** (`UserModelSourceTest`):
  - A search finds the config key only in `src/RbacSuite.php`.
  - Both fallbacks work.
  - With a custom user class: the relations, login, users list and settings page all use it.

### #16: Classes auto-detected with `class_exists()` (🟡)
- **Problem:**
  - The resolvers guessed: "if `App\Models\X` / `App\Http\Controllers\Rbac\X` exists, use it". Nothing showed which class really ran.
  - A project's own unrelated `App\Models\Role` would be picked up by accident.
  - A typo in the config was silently ignored.
- **What changed:**
  - `config/rbac-suite.php` lists **every** controller (12) and model (8) with its class. This list is the only place the package looks.
  - `RbacControllerResolver` / `RbacModelResolver` just read that list. There are no `class_exists()` checks and no guessing.
  - `rbac:install` copies the files and then points those config entries at the copies (`App\...`). An entry you set to your own class is never changed.
  - A wrong class in the config now fails loudly ("Target class … does not exist") instead of silently running another class.
- **Checked** (`ExplicitClassesTest`):
  - Same-named `App\...` classes that are not in the config are ignored.
  - The class in the config is the one that runs.
  - After install, the config points at the copies, and your own entry survives a reinstall.

### #17: Routes could load from four places (🟠)
- **Problem:**
  - `registerRoutes()` picked the first file that existed out of four:
    1. `config('rbac-suite.routes.file')`
    2. the project's `routes/rbac.php`
    3. the package `routes/rbac.php`
    4. the package `routes/web.php`
  - You could not tell which file was active.
- **What changed:**
  - All routes are in one file, **`routes/web.php`**. There are no paths or settings to choose a file.
  - The package `routes/rbac.php` was renamed to `routes/web.php`. The old `web.php`, which only did `require rbac.php`, is gone.
  - The package no longer loads any route file itself. `registerRoutes()`, `routeConfiguration()` and their `booting()` call were removed from `RbacSuiteServiceProvider`.
  - `rbac:install` puts the package routes into the project's `routes/web.php`, and Laravel loads that file as usual with the `web` middleware:
    - it replaces the fresh Laravel file (which only has the welcome page) once;
    - after that the file is yours, and install never overwrites it (except with `--force`).
  - The now-unused config keys `routes.enabled`, `routes.file`, `routes.prefix`, `routes.name_prefix` and `routes.middleware` were removed.
  - The install notice "host defines a `/` route in web.php" was removed. That route is now ours.
  - The config comment, the routes file header and the README were updated.
- **Checked** (`RoutesInWebPhpTest`):
  - The package has only `routes/web.php` and registers no routes by itself.
  - Install turns a fresh `web.php` into the package routes, with no `rbac.php` and no `routes.file`.
  - A route the project adds to `web.php` survives a second install.

### #18: URLs mixed naming styles (🟠)
- **Problem:**
  - The settings URLs were PascalCase, for example `/AuthPasswordSetting/GetSmtpSettings`.
  - Every other URL was kebab-case, for example `/master/user` and `/two-factor-verify`.
- **What changed:**
  - In `routes/web.php`, the prefix `AuthPasswordSetting` became `auth-settings`.
  - All 25 URLs under it are now kebab-case: `GetSmtpSettings` became `get-smtp-settings`, `UpdateUserMacSetting` became `update-user-mac-setting`, `WhatsApp` became `whatsapp`, and so on.
  - **Route names did not change** (`getSmtpSettings`, `auth.settings` and the others). The views build every URL with `route('name')`, so no view needed an edit.
  - `LoginController` drops a stale "intended" URL that points to the settings page. It now looks for `/auth-settings` instead of `AuthPasswordSetting`.
  - The install message now says the admin panel is at `/auth-settings`.
- **Checked** (`KebabUrlsTest`):
  - Every package URL is lowercase kebab-case.
  - `route('getSmtpSettings')` gives `/auth-settings/get-smtp-settings`.
  - An admin gets 200 from `/auth-settings`, and the old `/AuthPasswordSetting` URL gives 404.

### #19: Duplicate routes (🟠)
- **Problem:**
  - Five settings routes were second names for a route that already existed. They did the same thing as the original:

    | Duplicate | Same as |
    |---|---|
    | `get-email-settings` | `get-smtp-settings` |
    | `update-email-settings` | `update-smtp-settings` |
    | `test-email` | `send-test-email` |
    | `get-sms-gateway-settings` | `get-mobile-otp-gateway-settings` |
    | `update-sms-gateway-settings` | `update-mobile-otp-gateway-settings` |

  - Each one was another URL to protect and maintain, and the settings page used none of them.
- **What changed:**
  - The five duplicate routes were removed from `routes/web.php`. Each action now has exactly one URL.
  - Three `AuthSettingController` methods were removed. They only called the original method:
    - `updateEmailSettings()`
    - `getSmsGatewaySettings()`
    - `updateSmsGatewaySettings()`
  - `src/Support/SmsGatewaySettings.php` was removed. It was an empty copy (`extends MobileOtpSmsSettings {}`) that nothing used.
  - The settings page already used only the kept routes, so no view needed a change.
- **Checked** (`NoDuplicateRoutesTest`):
  - The five old route names no longer exist.
  - Each settings controller method is used by only one route.
  - An admin can still load and save SMTP and Mobile OTP settings through the kept routes.

### #20: `name_prefix` config broke the package views (🟠)
- **Problem:**
  - Setting `routes.name_prefix` (for example `rbac.`) renamed every route: `login` became `rbac.login`.
  - The package views still called `route('login')`, `route('dashboard')` and the others, so every page crashed with "Route [login] not defined".
- **What changed:**
  - This was solved by #17, which removed the `name_prefix` key with the other route config keys. No code reads it now.
  - The route names live in one place, `routes/web.php`, and the views use exactly those names.
  - If you rename a route in your `web.php`, also change the `route('…')` call in the view, because both are your files now.
  - No code change was needed for this issue.
- **Checked** (`ViewRouteNamesTest`):
  - No package file in `config/`, `src/` or `routes/` defines or reads `name_prefix`.
  - Every `route('…')` name in `resources/views` (more than 40) exists in `routes/web.php`.

### #21: `routes.auth_middleware` config was never used (🟡)
- **Problem:**
  - `config/rbac-suite.php` had `'auth_middleware' => ['web', 'auth']`, but no code ever read it.
  - Changing it did nothing, which misled anyone trying to change the middleware on protected pages.
  - The protected routes really use `Route::middleware(['auth'])` in `routes/web.php`.
- **What changed:**
  - The `auth_middleware` key was removed from `config/rbac-suite.php`.
  - To change the middleware of the protected pages, edit the `Route::middleware(['auth'])` group in your `routes/web.php`. That is the one place it is set, the same rule as #17.
- **Checked** (`NoAuthMiddlewareConfigTest`):
  - No package file in `config/`, `src/`, `routes/` or `resources/` has `auth_middleware`.
  - A guest opening `/dashboard` is redirected to `/login`, so the `auth` middleware in `web.php` still protects the pages.

### #22: `user_two_factor` had duplicate columns (🔴)
- **Problem:**
  - The table stored each value twice under two names:

    | Meaning | Column 1 | Column 2 |
    |---|---|---|
    | Which user | `emp_id` | `user_id` |
    | 2FA secret | `secret_key` | `google2fa_secret` |
    | 2FA turned on | `is_enabled` | `google2fa_enabled` |

  - Login read and wrote only `emp_id`. When a user set up 2FA at login, the row got `emp_id` but `user_id` stayed NULL.
  - The model relationship `$user->twoFactor()` uses `user_id`, so it found nothing for those users.
  - The settings screen wrote both copies and read with fallbacks (`google2fa_secret ?? secret_key`), so the two copies could disagree.
- **What changed:**
  - **Migration `000007`:** removed `emp_id`, `google2fa_secret` and `google2fa_enabled`. The table keeps one column per meaning: `user_id`, `secret_key` and `is_enabled`.
  - **`LoginController`:** all six 2FA lookups and saves use `user_id` instead of `emp_id`.
  - **`AuthSettingController`:**
    - reads and writes only `user_id`, `secret_key` and `is_enabled`;
    - the `emp_id`/`user_id` double lookups (`where … orWhere …`) became one `where('user_id', …)`;
    - the `?? fallback` reads were removed.
  - **`UserTwoFactor` model:** removed the casts and hidden entries for the dropped columns.
  - The settings screen JSON keeps its field names (`google2fa_enabled`, `google2fa_secret`), so the view did not change. Only the database columns behind them changed.
  - `email_login_otp.emp_id` is a different table and was not changed here.
- **Checked** (`TwoFactorOneColumnEachTest`):
  - The table has `user_id`, `secret_key` and `is_enabled`, and has none of `emp_id`, `google2fa_secret` or `google2fa_enabled`.
  - A user who sets up 2FA at login gets one row, and `$user->twoFactor` finds it. The secret matches and `is_enabled` is on.
  - An admin who saves 2FA in settings gets a row that `$admin->twoFactor` finds. Reading the settings back shows `google2fa_enabled: true` and `has_secret: true`.

### #23: Column names mixed PascalCase and snake_case (🟠)
- **Problem:**
  - `authentication_settings` and `password_rules` used PascalCase columns (`AuthSettingId`, `AuthCode`, `IsEnabled`, `OTPAttempt`, `RuleCode`, …), while every other table uses Laravel's snake_case.
  - They had their own date columns (`CreatedOn`, `UpdatedOn`, `DeletionDate`) and a `UserId` column that nothing used, and the models turned off Laravel timestamps (`$timestamps = false`, custom `$primaryKey`).
  - So code had to remember which table used which style, and the two tables did not behave like normal Eloquent models.
  - (`auth_provider_settings`, migration 000005, was already snake_case.)
- **What changed:**
  - **Columns renamed** (migrations 000003 and 000004, and every place that reads or writes them):

    | Before | After |
    |---|---|
    | `AuthSettingId`, `RuleId` | `id` |
    | `AuthCode`, `AuthName` | `auth_code`, `auth_name` |
    | `RuleCode`, `RuleName`, `RuleValue` | `rule_code`, `rule_name`, `rule_value` |
    | `IsEnabled`, `IsActive` | `is_enabled`, `is_active` |
    | `OTPAttempt`, `OTPResetTime`, `OTPExpiryTime` | `otp_attempt`, `otp_reset_time`, `otp_expiry_time` |
    | `CreatedOn`, `UpdatedOn` | `created_at`, `updated_at` (`$table->timestamps()`) |
    | `DeletionDate`, `UserId` | removed (never used) |

  - **Models `AuthSetting` and `PasswordRule`:** removed `$primaryKey`, `$timestamps = false` and `$dates`, so they use Laravel's `id` and timestamps. Defaults no longer set `CreatedOn`/`UpdatedOn` by hand.
  - **Updated to the new names:** `LoginController`, `AuthSettingController`, `ConfiguredPasswordRule`, `DeviceAuthorizationService`, both default seeders, `auth/login.blade.php` and `master/AuthSettings/setting.blade.php`.
  - The settings page now sends `id`, `auth_code`, `is_enabled`, `rule_code` and `rule_value`. The JSON the page reads back keeps its camelCase keys (`authSettingId`, `isEnabled`, `ruleCode`, …), so the page's display code did not change.
- **Checked** (`SnakeCaseColumnsTest`, plus all earlier tests updated to the new names):
  - Both tables have exactly the snake_case columns above, with `id`, `created_at` and `updated_at`, and no `CreatedOn`, `UpdatedOn`, `DeletionDate` or `UserId`.
  - The default rows are seeded with `created_at` and `updated_at` filled.
  - An admin saves auth settings and password rules through the routes, the database has the new values, and reading them back returns them.
  - A plain email and password login still works.
### #24: `user_id` columns had no foreign keys (🟠)
- **Problem:**
  - Three tables point at a user, but the database did not know that:

    | Table | Before |
    |---|---|
    | `email_login_otp` | `emp_id` `integer`, nullable, no foreign key |
    | `user_two_factor` | `user_id` `integer`, nullable, no foreign key, not unique |
    | `user_devices` | foreign key only if the users table already existed, otherwise a plain `unsignedBigInteger` |

  - `users.id` is `unsignedBigInteger`, so `integer` was the wrong type.
  - Rows could point at users that do not exist, and deleting a user left their OTP, 2FA and device rows behind.
  - The `twoFactor()` relationship is `hasOne`, but nothing stopped a user from getting two 2FA rows.
- **What changed:**

  | Table | After |
  |---|---|
  | `email_login_otp` | `emp_id` renamed to `user_id`: `foreignId('user_id')->constrained(users)->cascadeOnDelete()` |
  | `user_two_factor` | `foreignId('user_id')->unique()->constrained(users)->cascadeOnDelete()` (one row per user) |
  | `user_devices` | always `foreignId('user_id')->constrained(users)->cascadeOnDelete()` (the "if users table exists" branch removed) |

  - `user_id` is not nullable in all three tables; every place that saves these rows always passes a real user id.
  - `email_login_otp` and `user_devices` stay non-unique on `user_id`, because a user can have several OTP rows and several devices.
  - The users table name comes from the configured user model, the same way migration `000008` already did it.
  - **Code:** `EmailLoginOtp` model fillable and the OTP save in `LoginController` use `user_id` instead of `emp_id`.
  - Users are soft-deleted by default, so the rows are removed only when a user is really deleted (`forceDelete`).
- **Checked** (`UserIdForeignKeysTest`):
  - In all three tables `user_id` is a non-null foreign key to `users.id` with `ON DELETE CASCADE`, and `emp_id` is gone.
  - Only `user_two_factor.user_id` is unique, and saving a second 2FA row for the same user is rejected.
  - Saving a row for a user id that does not exist is rejected.
  - Force-deleting a user removes their OTP, 2FA and device rows, and leaves other users' rows alone.
  - Email OTP login and 2FA login still work (`SessionRegenerateAfterOtpTest`, `TwoFactorOneColumnEachTest`).
### #25: `users.is_active` was a 1-character string (🟠)
- **Problem:**
  - Migration `000002` made `is_active` a `string(1)` holding `'0'` or `'1'`, and `HasRbacUser` cast it to `string`.
  - So every check had to compare strings: `(string) $user->is_active === '0'` in six places in `LoginController`, and `=== '1'` in `UserController` and `isActive()`.
  - Writing `true`, `1` or `'1'` all meant the same thing, but `if ($user->is_active)` was not safe to use, and the toggle-status endpoint needed a `match` block just to turn input into `'0'`/`'1'`.
- **What changed:**

  | Place | Before | After |
  |---|---|---|
  | Migration `000002` | `string('is_active', 1)->default('1')` | `boolean('is_active')->default(true)` |
  | `HasRbacUser` cast | `'is_active' => 'string'` | `'is_active' => 'boolean'` |
  | `HasRbacUser::isActive()` | `(string) $this->is_active === '1'` | `(bool) $this->is_active` |
  | `LoginController` (6 checks) | `(string) $user->is_active === '0'` | `! $user->is_active` |
  | `UserController` validation | `in:0,1` | `boolean` (still accepts the form's `'0'`/`'1'`) |
  | `UserController` saves | `(string) $request->input('is_active')`, `'1'` | `$request->boolean('is_active')`, `true` |
  | `UserController::toggleStatus` | `match` to `'0'`/`'1'`, returns `"is_active": "1"` | `boolean` rule, returns `"is_active": true` |
  | User list filter | `where('is_active', '1')` / `'0'` | `where('is_active', true)` / `false` |
  | `RegisterController`, `DefaultAdminUserSeeder` | `'1'` | `true` |
  | `user/create.blade.php` | `(string) ($user->is_active ?? '1')` | `($user->is_active ?? true) ? '1' : '0'` (the select still posts `1`/`0`) |
  | `user/index.blade.php` | `String(response.is_active) === '1'` | `response.is_active === true` |

  - `! $user->is_active` also works for a User model without the `HasRbacUser` cast, because PHP treats `0` and `'0'` as false.
- **Checked** (`IsActiveBooleanTest`, using the package's fixture User model, the same as a fresh project's User with `HasRbacUser`):
  - The migration makes a boolean column. A new user is active by default and reads back as `true`; after deactivating, it reads back as `false`, and `isActive()` agrees.
  - An inactive user cannot log in; an active user can.
  - The admin toggles a user's status with `'0'` (what the users list page sends) and with JSON `true`. The response has `is_active: false/true` and the right label. Any other value is rejected with 422.
  - The admin creates a user with "Inactive" selected on the form, and the database stores `0`.
### #26: Auth settings were cached in a `static` array (🟠)
- **Problem:**
  - `LoginController::getAuthSetting()` saved every setting it read in `protected static array $authSettingsCache`.
  - A `static` property lives as long as the PHP process. With normal PHP-FPM that is one request, but Octane and queue workers keep one process alive for thousands of requests.
  - `AuthSetting::clearCache()` (called on save) only emptied the array in the worker that handled the save. Every other worker kept the old values, so turning Email OTP, Mobile OTP or 2FA on or off had no effect on those workers until they restarted.
- **What changed:** the cache is gone. `getAuthSetting()` now runs one small indexed query each time it is needed.

  | Place | Before | After |
  |---|---|---|
  | `LoginController` | `static $authSettingsCache`, `getAuthSetting()` reads the array first, `resetSettingsCache()` | `getAuthSetting()` always reads the DB; property and `resetSettingsCache()` removed |
  | `AuthSetting` model | `booted()` saved/deleted hooks and `clearCache()` calling the controller | removed (no cache left to clear) |
  | `AuthSetting::ensureDefaultSettings()` | started with `self::clearCache()` | call removed |
  | `AuthSettingController` | 7 `AuthSetting::clearCache()` calls after saves | removed |
  | `DefaultAuthSettingsSeeder` | ended with `AuthSetting::clearCache()` | removed |
  | `tests/TestCase.php` | `tearDown()` calling `AuthSetting::clearCache()` | `tearDown()` removed |

  - `PasswordRule::clearCache()` was kept: it uses Laravel's `Cache` store, which all workers share, so it does not have this problem.
- **Checked** (`NoStaticSettingsCacheTest`):
  - `LoginController` has no `authSettingsCache` property, no `resetSettingsCache()` method and no static property about settings; `AuthSetting` has no `clearCache()`; nothing in `src`, `database` or `resources/views` mentions the old names.
  - Long-running worker in one process: log in with Email OTP off (logged in), log out, turn Email OTP on with a plain DB update (like another worker saving it), log in again: the user is sent to `/otp-verify` and is not logged in, so the new setting was picked up without a restart.
### #27: The captcha image was printed directly instead of returned as a Response (🟠)
- **Problem:**
  - `LoginController::generateCaptcha()` called `header('Content-Type: image/png')` and `imagepng($img)`, which print straight to PHP's output, and then returned nothing.
  - Laravel then sent its own empty response with `Content-Type: text/html` (confirmed with `curl -I /captcha`), after the PNG bytes were already printed.
  - Because the bytes went out before Laravel's response, its headers (session cookie, middleware headers) could not be sent properly, and tests or Octane could not capture the image at all.
  - The same 5 lines were copied 3 times (captcha off, bad config, real image).
- **What changed:**

  | Place | Before | After |
  |---|---|---|
  | Output | `header()` + `imagepng()` print directly, method returns nothing | `ob_start()` / `imagepng()` / `ob_get_clean()` captures the bytes, then `return response($png, 200, [...])` |
  | Headers | `Content-Type: text/html` from Laravel | `Content-Type: image/png` and `Cache-Control: no-store, no-cache, must-revalidate` |
  | Structure | 3 separate blocks that each create, print and destroy an image | one white image is created first; the code and noise are drawn only when captcha is on and configured; one `return` at the end |
  | `imagedestroy()` | called 3 times | removed: it does nothing since PHP 8 and is deprecated in PHP 8.5 |

  - Behaviour is the same: captcha off or misconfigured gives a blank 120x40 image (misconfigured also clears the stored code and logs the error); captcha on stores a new 5-character code in the session and draws it.
- **Checked** (`CaptchaResponseTest`):
  - `generateCaptcha()` has no `header(` call and returns `response(`.
  - Captcha on: nothing is printed to real output, the response is a 120x40 PNG with `image/png` and `no-store`, the session cookie is set, a 5-character code is stored, the image is not blank, and each request makes a new code.
  - Captcha off: blank PNG and no code in the session.
  - Bad provider URL: blank PNG and the old code is removed from the session.
  - The code from `/captcha` is accepted by `/login` and the user is logged in.
### #28: `rbac_asset()` checked the disk up to 3 times per asset (🟠)
- **Problem:**
  - `RbacAsset::url()` called `file_exists()` on up to 3 folders for every asset: `public/vendor/rbac-suite/`, `public/vendor/rbac-suite/assets/`, then `public/assets/`.
  - The views have 33 `rbac_asset()` calls, most of them in the shared layout files, so one admin page could do dozens of disk checks just to build URLs.
  - Only the first folder is ever right: `rbac:install` publishes `resources/assets` to `public/vendor/rbac-suite`. The other two were fallbacks for old layouts, and the third could even pick up an unrelated file from the host's own `public/assets`.
- **What changed:**

  | Place | Before | After |
  |---|---|---|
  | `RbacAsset::url()` | up to 3 `file_exists()` checks, then the configured prefix as a last resort | `asset(trim(config('rbac-suite.assets_prefix'), '/').'/'.ltrim($path, '/'))`: no disk checks |
  | Where assets come from | first folder that has the file | always `config('rbac-suite.assets_prefix')`, default `vendor/rbac-suite` (the folder `rbac:install` publishes to) |
  | README "Assets" note | "resolve from `public/vendor/rbac-suite/...` first" | builds URLs under `public/vendor/rbac-suite/...` without checking the disk; set `RBAC_ASSETS_PREFIX` to use another folder or a CDN |

  - `rbac_asset()` and `@rbacAsset()` both call `RbacAsset::url()`, so both are fixed.
- **Checked** (`AssetNoDiskCheckTest`):
  - `RbacAsset.php` (without comments) has no `file_exists`, `is_file`, `public_path` or `File::`.
  - `rbac_asset('css/app.css')`, `rbac_asset('/css/app.css')` and `@rbacAsset('css/app.css')` all give `<app url>/vendor/rbac-suite/css/app.css`; a missing file gives the same kind of URL (nothing is checked).
  - Changing `rbac-suite.assets_prefix` to `/my-assets/` or `https://cdn.example.com/rbac/` changes the URLs.
  - Every `rbac_asset('...')` path used in the package views (more than 20) exists in `resources/assets`, so after `rbac:install` all of them exist under `public/vendor/rbac-suite`.
### #29: Mobile numbers only accepted Indian numbers (🟠)
- **Problem:**
  - Registration and the admin user form (create and update) checked mobile numbers with `/^(?:\+91)?[6-9]\d{9}$/`: only `+91` or 10 digits starting 6–9. A US, UK or any other number was rejected with "Please enter a valid 10-digit mobile number."
  - The register "already registered" check also hard-coded `+91` (it looked for `number`, `number without +91`, `+91 + number`).
  - Mobile OTP and WhatsApp OTP in `LoginController` already used a different, international rule (`/^\+?[1-9]\d{7,14}$/`), so the forms and the OTP sender did not agree.
  - The admin form's mobile field had the `onlyNumber` class, whose JavaScript blocks typing `+`, so a country code could not even be entered.
- **What changed:** one rule in config, used everywhere.

  | Place | Before | After |
  |---|---|---|
  | `config/rbac-suite.php` | (nothing) | new `mobile_number_regex`, default `/^\+?[1-9]\d{7,14}$/` (international E.164: 8 to 15 digits, optional `+`, no leading 0), with an India-only example in the comment |
  | `UserController` store + update | `regex:/^(?:\+91)?[6-9]\d{9}$/` | `'regex:'.config('rbac-suite.mobile_number_regex')` |
  | `RegisterController` | same India regex | same config rule |
  | `RegisterController` duplicate check | `number`, `number without +91`, `'+91'.number` | the number with and without the leading `+` |
  | `LoginController` Mobile OTP + WhatsApp OTP | its own hard-coded regex (2 places) | the same config rule |
  | Error message | "Please enter a valid 10-digit mobile number." | "Please enter a valid mobile number: 8 to 15 digits, with the country code (for example +14155552671)." |
  | `master/user/create.blade.php` | `onlyNumber` class (blocks `+`), "10 digits starting 6-9, with optional +91", `maxlength="15"` | no `onlyNumber`, `inputmode="tel"`, placeholder `+14155552671`, `maxlength="16"` (15 digits + `+`) |

  - A project that wants only one country sets `mobile_number_regex` in its published config (for example India: `/^(?:\+91)?[6-9]\d{9}$/`); forms and OTP all follow it.
- **Checked** (`MobileNumberFormatTest`):
  - No file in `src`, `resources/views` or `database` contains `[6-9]`, `+91` or a hard-coded `\d{7,14}`; the config rule accepts `+14155552671`, `+447911123456`, `+919876543210`, `9876543210`, `+61412345678`, `+8613812345678` and rejects `12345`, `+0123456789`, `abc1234567`, `+1 415 555 2671`, 16 digits and a leading `0`.
  - `/register` saves each valid number and rejects each invalid one; `14155552671` is reported as already registered when `+14155552671` exists.
  - The admin creates a user with `+447911123456`, is refused `12345`, updates to `+14155552671` and is refused `+0123`; the form's mobile input has no `onlyNumber` and has `inputmode="tel"`.
  - Setting `mobile_number_regex` to the India rule makes `/register` reject `+14155552671` and accept `+919876543210`.
### #30: Auth pages loaded Bootstrap 4 from a CDN while the app bundles Bootstrap 5 (🟠)
- **Problem:**
  - The package bundles Bootstrap **5.3.5** (`resources/assets/css/bootstrap.css`), which the admin layout and `master-without-nav` pages use.
  - 8 standalone auth pages instead loaded Bootstrap **4.5.2** (7 pages) or **4.6.2** (`otp-verify`) from `cdn.jsdelivr.net`, and 4 of them also loaded Font Awesome 6.5 from `cdnjs`.
  - So the login, register, password and OTP pages looked different from the rest of the app, needed internet access to style at all (offline, intranet or a strict Content-Security-Policy gave an unstyled page), and used Bootstrap 4 class names that would break as soon as Bootstrap 5 was used (for example the "Forgot password?" link relied on `ml-auto` to sit on the right).
- **What changed** (`login`, `register`, `passwords/email`, `passwords/reset`, `otp-verify`, `mobile-otp-verify`, `whatsapp-otp-verify`, `two-factor`):

  | Place | Before | After |
  |---|---|---|
  | Bootstrap CSS | `cdn.jsdelivr.net/npm/bootstrap@4.5.2` (or `@4.6.2`) | `rbac_asset('css/bootstrap.css')`: the bundled Bootstrap 5, same file as the admin pages |
  | Icons | `cdnjs.../font-awesome/6.5.0/css/all.min.css` | `rbac_asset('css/icons.css')`: the bundled icons (Font Awesome 5); all 6 icons used (`fa-envelope`, `fa-eye`, `fa-eye-slash`, `fa-lock`, `fa-phone`, `fa-user`) exist there |
  | `form-group` (12 places; removed in Bootstrap 5) | `class="form-group ..."` | `class="mb-3 ..."` (same 1rem bottom margin) |
  | `font-weight-bold` (3) | Bootstrap 4 name | `fw-bold` |
  | `ml-1` (3), `ml-auto` (1) | Bootstrap 4 names | `ms-1`, `ms-auto` |

  - `two-factor-setup` and `two-factor-verify` use only their own CSS, and `verify` / `passwords/confirm` already use the Bootstrap 5 layout, so they did not change.
  - Note: the bundled `icons.css` itself still `@import`s the Unicons font from a CDN; that is the same for the admin pages and is not part of this issue.
- **Checked** (`AuthViewsBootstrap5Test`, on the package's view files):
  - The bundled `bootstrap.css` is v5 and `icons.css` is Font Awesome 5.
  - No view in `resources/views` loads `bootstrap@...`, `bootstrap.min.css` or `font-awesome` from a CDN.
  - Each of the 8 pages loads `rbac_asset('css/bootstrap.css')` exactly once, and every page that uses `fa fa-...` icons loads `icons.css`.
  - No page in `resources/views/auth` uses a Bootstrap 4-only class (`form-group`, `font-weight-*`, `ml-*`/`mr-*`/`pl-*`/`pr-*` incl. `-auto`, `float-left/right`, `text-left/right`, `btn-block`, `custom-*`, `input-group-append/prepend`, `badge-*`, `no-gutters`, `sr-only`).
  - Every class used in the 8 pages is defined in the bundled Bootstrap 5 / icons CSS or in the page's own `<style>` (this is what found the leftover `ml-auto`).
  - All 8 pages still compile with Blade and pass `php -l`.
### #31: The users table re-checked the logged-in user's rights on every row (🟡)
- **Problem:**
  - In `UserController::index()` (the DataTables JSON), the `status` and `action` column closures run once **per row**.
  - Inside them the code asked about the **logged-in user** again each time: `auth()->user()->isAdmin()` and `can('user-edit')` / `can('user-view')` / `can('user-password-change')` / `can('user-delete')`, plus a second `can('user-edit')` in the status column. That answer is the same for every row.
  - Measured before the fix: 4 rows = 21 permission (Gate) checks, 34 rows = **171**, about 5 more for every row. The row user's own `isAdmin()` was fine, because `roles` is eager-loaded with `with('roles')`, so it needs no query.
- **What changed** (`UserController::index()` only):

  | Place | Before | After |
  |---|---|---|
  | Before `DataTables::of()` | nothing | `$viewer = auth()->user()`, then `$viewerIsAdmin`, `$canView`, `$canEdit`, `$canChangePassword`, `$canDelete` worked out **once** |
  | `status` column | `can('user-edit')` per row; `method_exists(...) ? isAdmin() : false` | `use ($canEdit)`; `$user->isAdmin()` (eager-loaded roles) |
  | `action` column | 4 `can()` calls + `auth()->user()->isAdmin()` per row; row `isAdmin()` called twice | `use (...)` the 5 values; row `$isAdmin` worked out once and used for Edit, Change Password and Delete |

  - Which buttons and switches appear is unchanged.
- **Checked** (`UserIndexQueriesTest`, calling the users table JSON as a fresh logged-in user):
  - After the fix: 4 rows = 5 Gate checks, 34 rows = 5 Gate checks (4 in the controller + 1 from the route's `can:user-view` middleware); the query count does not grow either (7 → 5, the second run has a warm permission cache).
  - Admin viewer: admin row has a disabled switch with the "Admin users cannot be activated" tooltip, no Delete, but Edit and Change Password; a normal row has every button and an enabled switch.
  - Viewer with only `user-view` + `user-edit`: normal row shows View and Edit only; the admin row shows View but no Edit and a disabled switch. After removing `user-edit`, the switch is disabled with "Permission required to change status" and Edit is gone.
### #32: Views pick their layout in two different ways

**Problem:** 11 views (dashboard, users, roles, permissions, auth settings) used `@extends(\Parth\LaravelRbacSuite\RbacSuite::getLayout())`. The other views and the layouts used `rbac_view_name(...)`. `getLayout()` read a `layout` config whose default was `rbac-suite::layouts.master`, but on a fresh install the views are published straight into `resources/views`. The service provider also checked that layout on every boot. So there were two systems for the same job.

**What changed:**

| File | Before | After |
|---|---|---|
| 11 admin views | `@extends(\Parth\LaravelRbacSuite\RbacSuite::getLayout())` | `@extends(rbac_view_name('layouts.master'))` |
| `config/rbac-suite.php` | `'layout' => env('RBAC_LAYOUT', 'rbac-suite::layouts.master')` | removed |
| `src/RbacSuite.php` | `layout()` and `getLayout()` | removed |
| `src/Facades/RbacSuite.php` | `@method layout()` / `getLayout()` | removed |
| `src/Support/RbacViewResolver.php` | `resolveLayout()` | removed (`resolve()` handles every view, layouts included) |
| `src/RbacSuiteServiceProvider.php` | Boot-time "synchronize layout config" block plus its import | removed |
| `README.md` | "one-line configuration to inherit custom host layouts" | Pages extend `layouts.master`; to use your own layout, change that one `@extends` line |

To use your own layout, edit the published `resources/views/layouts/master.blade.php`, or the `@extends` line in a page.

**Checked:** scratchpad `LayoutResolutionTest` (4 tests):
- all 13 `@extends` lines are `rbac_view_name('layouts.*')`;
- `getLayout`, `resolveLayout`, `RBAC_LAYOUT` and `rbac-suite.layout` no longer appear anywhere;
- the 11 views compile;
- the dashboard, roles, permissions and users pages render inside the master layout (`layout-wrapper`).

The earlier fixes' tests still pass. RABC-laravel is unchanged.

### #33: No CI workflow, no CHANGELOG and no UPGRADE guide (🟡)

**Problem:**
- Nothing ran the tests on a push or a pull request, so a broken change could be merged without anyone noticing.
- The repo's own tests in `tests/` were already broken: 49 of 75 failed even before these fixes. The reasons:
  - **Shared skeleton app:** Testbench starts every test from one skeleton app inside `vendor/`. `rbac:install` and `vendor:publish` wrote models, config and views into it, and the next test loaded them. This caused errors like `App\Models\Permission` not found.
  - **No routes:** since #17 the package no longer loads routes itself, and the tests never loaded `routes/web.php`.
  - **Old names:** the tests still used the PascalCase columns (#23), the old URLs `/AuthPasswordSetting/...` (#18), the nine publish tags (#9), `getLayout()` (#32) and `clearCache()` (#26).
- There was no CHANGELOG to say what changed in each release, and no UPGRADE guide for the breaking changes.

**What changed:**

| File | Before | After |
|---|---|---|
| `.github/workflows/tests.yml` | did not exist | Runs on push to `main` and on every pull request, for PHP 8.2 / Laravel 11, PHP 8.3 / Laravel 12 and PHP 8.4 / Laravel 13. The steps are `composer validate --strict`, install that Laravel version, `php -l` on every PHP file, then `vendor/bin/phpunit`. |
| `tests/TestCase.php` | every test shared the one skeleton app in `vendor/`; no routes loaded | Each test gets its own copy of the skeleton app, which is deleted in `tearDown()`. `defineWebRoutes()` loads the package `routes/web.php`, as `rbac:install` does in a real project. |
| 12 tests in `tests/Feature/` | old columns, URLs, publish tags, `getLayout()` and `clearCache()` | `auth_code`, `is_enabled`, `rule_code`, `user_id` and the other new columns; `route('updateAuthenticationSettings')` and the other route names instead of fixed URLs; the single `rbac-suite` tag; layout tests that check the published `layouts/master.blade.php`. No new test files were added. |
| `CHANGELOG.md` | did not exist | v1.0.5, v1.0.6 and an **Unreleased** section listing every fix in this file (Security / Changed / Removed / Added) |
| `UPGRADE.md` | did not exist | Breaking changes from 1.0.x: install and publish tag, routes and URLs, config keys, every renamed or dropped column, and removed methods. Because there are no upgrade migrations, it recommends a fresh install. |
| `README.md` | no link to either file | New "Changelog, Upgrading and Tests" section |

**Laravel 11 note:**
- Laravel 11 is past its security-support date, so every `laravel/framework` 11.x release has an open security advisory, and Composer refuses to install it.
- The Laravel 11 CI job runs `composer config audit.block-insecure false` first, so we keep testing it while `composer.json` still allows `^11.0`.

**Checked:** the workflow steps were run locally on a clean copy of the package:

| PHP / Laravel | Result |
|---|---|
| PHP 8.4 / Laravel 13.45 (testbench 11) | OK (75 tests) |
| PHP 8.3 / Laravel 12.75 (testbench 10) | OK (75 tests, 605 assertions) |
| PHP 8.2 / Laravel 11.57 (testbench 9) | OK (75 tests, 603 assertions), with the advisory block turned off as above |

- `composer validate --strict` passes.
- RABC-laravel is unchanged.

### #34: `/` still showed Laravel's welcome page after install (🟠)

**Problem:**
- After `rbac:install`, opening `/` showed Laravel's welcome page, not the login page as the README says. The installer only printed a notice and left `Route::get('/')` in `routes/web.php`.
- Most of this was already fixed by #17: install now replaces the fresh Laravel `web.php` (the welcome page) with the package routes, and the "host defines `/`" notice is gone.
- Two leftovers remained:
  - The `/` route was wrapped in `if (config('rbac-suite.routes.redirect_root', true))`, a config switch for a route. Every other route is just a line in `web.php` (#17).
  - `RootRedirectController` had 4 fallback steps (configured route, `dashboard` route, render the dashboard view, login) plus a loop check, where only 2 are needed.

**What changed:**

| File | Before | After |
|---|---|---|
| `routes/web.php` | `if (config('rbac-suite.routes.redirect_root', true)) { Route::get('/', …) }` | `Route::get('/', RootRedirectController::class)->name('rbac.root');` To use your own home page, change or remove this line. |
| `config/rbac-suite.php` | `'redirect_root' => env('RBAC_REDIRECT_ROOT', true)` | removed |
| `RootRedirectController` | 4 fallbacks, loop check, could return a view | guest → `route('login')`, logged in → `route(config('rbac-suite.routes.dashboard_route', 'dashboard'))` |
| `CHANGELOG.md`, `UPGRADE.md` | – | list `redirect_root` as removed |

`dashboard_route` is kept for now. It is part of #37, which decides where users land after login, register and reset.

**Checked:** scratchpad `RootRouteTest` (3 tests):
- `redirect_root` / `RBAC_REDIRECT_ROOT` appear nowhere in `src`, `config`, `routes`, `resources` or the README, and the `/` route is a plain line in `web.php`.
- Install on a fresh `web.php` (welcome page) replaces it: the welcome page is gone, the `/` route is there, and the published config has no `redirect_root`.
- `/` sends a guest to `/login`, and the admin to `/dashboard` (or to the route set in `dashboard_route`).

The repo suite still passes (75 tests, Laravel 13).

### #35: Restore never worked, so it was removed (🔴)

**Problem:**
- `restore()` checked `method_exists($userClass, 'onlyTrashed')`. That is always `false`: `onlyTrashed()` and `withTrashed()` are not methods on the model. `SoftDeletes` adds them to the **query builder** as macros (through `SoftDeletingScope`), and `method_exists()` cannot see macros. So every restore returned 404 "Restore not supported on this model".
- `show()` had the same dead check with `withTrashed`, and `index()` had a "Deleted" badge that could never appear because it never loaded deleted users.
- `restore()` also checked "is this email used by another user?" That could never be true either: `users.email` is unique in the database, and the create/update rules (`Rule::unique`) count deleted users too.
- So restore was a route, a method and UI code that did nothing. Decision: **remove restore** and keep delete as a soft delete.

**What changed:**

| File | Before | After |
|---|---|---|
| `routes/web.php` | `POST master/user/{user}/restore` → `restore` | removed |
| `UserController::restore()` | always 404 | removed |
| `UserController::index()` | dead `method_exists(…, 'trashed')` → "Deleted" badge | removed. The `SoftDeletes` scope already leaves deleted users out. |
| `UserController::show()` | dead `method_exists(…, 'withTrashed')`, status could be `Deleted` | removed. A deleted user gives 404, and status is `Active` / `Inactive`. |
| `master/user/index.blade.php` | `Deleted` branch in the View modal | removed |

Not changed: `HasRbacUser` still uses `SoftDeletes`, and `deleted_at` stays in the migration. **Delete** keeps the row and sets `deleted_at`, and the user is hidden everywhere in the panel. The email stays taken, because the row is still in the table.

**Checked:** scratchpad `UserDeleteNoRestoreTest` (5 tests):
- Delete is still a soft delete: the row is kept and `deleted_at` is set.
- The deleted user is not in the users list, `show` returns 404, and no row has a restore button.
- `master.user.restore` is not registered, `UserController` has no `restore()`, and `POST …/restore` returns 404. The user stays deleted.
- Creating a user with a deleted user's email fails with 422 on `email`.
- `restore`, `withTrashed`, `onlyTrashed`, `trashed(` and `'Deleted'` appear nowhere in `UserController`, `routes/web.php` or the users view.

The repo suite still passes (75 tests, Laravel 13). It has 602 assertions now, not 603: the duplicate-route check makes one assertion per route, and there is one route fewer. RABC-laravel was not changed.

### #36: Email OTP overrode the app's mailer (🔴)

**Problem:**
- Before sending an OTP, `EmailOtpSmtpSettings::apply()` always ran `config(['mail.default' => 'smtp', 'mail.from.address' => …])`.
- An app on SES, Mailgun, Postmark, sendmail, `log` or `array` was switched to SMTP. With no SMTP saved on the settings page there was no host, so validation failed and Email OTP login sent the user back to `/login`.
- `EmailOtpMailConfiguration::validate()` called `apply()` first, so `mail.default` was always `smtp` and its Mailgun / SES / Postmark / sendmail checks could never run.
- The change lasted for the rest of the request: any other mail sent afterwards also went through SMTP with the OTP "from" address.
- `validate()` also refused `log` / `array` unless `APP_ENV=testing`, which is an environment-based exception in package code (like #8).

**What changed:**

| File | Before | After |
|---|---|---|
| `EmailOtpSmtpSettings` | `apply()` overwrote `mail.default`, `mail.mailers.smtp.*` and `mail.from.*` | `apply()` removed. New `mailer()`: if SMTP is saved on the settings page, it builds a **separate** mailer `rbac_smtp` from it and returns that name. If not, it returns the app's own `mail.default`. New `from()`: the saved "from", or the app's `mail.from`. The app's config is never changed. |
| `EmailOtpMailConfiguration::validate()` | `apply()`, then checked `mail.default` (always smtp) | checks the mailer from `mailer()`, so the SES / Mailgun / Postmark / sendmail checks run. The `APP_ENV=testing`-only `log` / `array` rule was removed: the app chooses its own mailer. |
| `LoginController::sendEmailOtp()` | `apply()` + `Mail::send(…)` | `Mail::mailer(EmailOtpSmtpSettings::mailer())->send(…)` with `from()` |
| `AuthSettingController` | `apply()` after saving SMTP and before the test email | no `apply()` after saving. The test email uses `Mail::mailer(…)->send(…)` with `from()`. |

Flow now:
```
Email OTP login
 ├─ SMTP saved on the settings page? ─ yes ─► send with 'rbac_smtp' (built from the saved settings)
 └─ no ───────────────────────────────────► send with the app's mailer (MAIL_MAILER: ses, log, array, …)
mail.default and mail.from stay as the app set them → other mail is not affected
```

**Checked:** scratchpad `EmailOtpAppMailerTest` (6 tests):
- With `mail.default = array` and no SMTP saved, Email OTP login is not sent back to `/login`. The OTP mail arrives through the `array` mailer (to the user, from `mail.from`, subject "Your OTP Code"), and `mail.default` / `mail.from` are unchanged.
- With `APP_ENV=local` and the `log` mailer, validation passes.
- With the `mailgun` mailer and no Mailgun keys, validation fails with the Mailgun message (this check never ran before).
- With SMTP saved, `mailer()` returns `rbac_smtp` built from the saved host, port, user and password, `from()` returns the saved sender, and the app's `mail.default` / `mail.from` are unchanged. After the settings change, the next send uses the new host and port.
- If the saved SMTP server cannot be reached, login goes back to `/login` with an error, the app is still on its own mailer, and nothing is sent through it.
- `src` has no `'mail.default' =>`, `'mail.from.address' =>` or `EmailOtpSmtpSettings::apply` left.

On the old code all 6 fail (the first one with "sent back to /login"). The repo suite still passes (75 tests, Laravel 13), and RABC-laravel was not changed.

### #37: After register, reset, confirm or verify, users went to `/`, not the dashboard (🟠)

**Problem:**
- `RegisterController`, `ResetPasswordController`, `ConfirmPasswordController` and `VerificationController` each had a `redirectTo()` that read `config('rbac-suite.routes.home', 'home')`.
- The config has no `routes.home` key, and no route is named `home` (the package route is `dashboard`), so all four fell back to `/`. That costs an extra redirect (`/` → `/dashboard`) and ignores the configured page.
- `LoginController` used a third rule: `dashboard_route`, then `routes.home`, then `dashboard`, then `/dashboard`. `RootRedirectController` used `dashboard_route`. That made three different ways to decide the same "home page".
- Where users land was not documented.

**What changed:**

| File | Before | After |
|---|---|---|
| `src/RbacSuite.php` (+ facade docblock) | – | `dashboardUrl()`: `route(config('rbac-suite.routes.dashboard_route', 'dashboard'))`, the one place this is decided |
| `Register` / `ResetPassword` / `ConfirmPassword` / `Verification` controllers | `routes.home` → `Route::has` → `/` | `redirectTo()` returns `RbacSuite::dashboardUrl()`. The unused `Route` imports were removed. |
| `LoginController` (after a successful login) | 4-step fallback chain plus a "not `/`" check | `redirect()->intended(RbacSuite::dashboardUrl())` |
| `RootRedirectController` | `redirect()->route(config(…dashboard_route…))` | `redirect()->to(RbacSuite::dashboardUrl())` |
| `config/rbac-suite.php`, `README.md` | not documented | explain `dashboard_route` / `RBAC_DASHBOARD_ROUTE`: the page after login, register, reset, confirm, verify and on `/` |

A wrong route name in `dashboard_route` now gives Laravel's normal "Route not defined" error instead of a quiet fallback to `/`.

**Checked:** scratchpad `HomeRedirectTest` (6 tests):
- All four `redirectTo()` and `RbacSuite::dashboardUrl()` return `/dashboard`. With `dashboard_route = auth.settings` they all return `/auth-settings`.
- Register → `/dashboard`. Password reset with a real token → `/dashboard`.
- Password confirm → `/dashboard`. `email/verify` for a verified user → `/dashboard`.
- Login and `/` follow the same setting (`/dashboard`, then `/auth-settings` after changing it).
- `routes.home` appears nowhere in `src` or `config`, and the README documents `dashboard_route`.

On the old code 5 of the 6 fail (register, reset and confirm went to `/`). The repo suite still passes (75 tests, Laravel 13), and RABC-laravel was not changed.

### #38: The SMS and WhatsApp gateways could not be swapped (🟡)

**Problem:**
- `LoginController` created the senders with `app(MobileOtpSmsGatewayService::class)` and `app(WhatsAppOtpGatewayService::class)`.
- There was no interface and no config key. To use another provider (Twilio, Vonage, …) a project had to bind its own class over the package's concrete class in a service provider, and nothing said so.

**What changed:**

| File | Before | After |
|---|---|---|
| `src/Contracts/OtpGateway.php` (new) | – | Interface with one method: `sendOtp(string $mobileNumber, string $otp): array` that returns `['success' => bool, 'error' => ?]` |
| `MobileOtpSmsGatewayService`, `WhatsAppOtpGatewayService` | plain classes | `implements OtpGateway` (no other change) |
| `config/rbac-suite.php` | – | `'gateways' => ['sms' => MobileOtpSmsGatewayService::class, 'whatsapp' => WhatsAppOtpGatewayService::class]` |
| `src/RbacSuite.php` (+ facade docblock) | – | `otpGateway($channel)`: builds the class set in `rbac-suite.gateways.<channel>`. The `OtpGateway` return type refuses a class that doesn't implement the interface. |
| `LoginController` | `app(MobileOtpSmsGatewayService::class)` / `app(WhatsAppOtpGatewayService::class)` | `RbacSuite::otpGateway('sms')` / `RbacSuite::otpGateway('whatsapp')`. The two service imports were removed. |
| `README.md` | not documented | "5. Using your own SMS / WhatsApp provider", with an example class and config |

**Checked:** scratchpad `OtpGatewayConfigTest` (5 tests):
- The package config lists both default gateways, and `otpGateway('sms')` / `otpGateway('whatsapp')` return them.
- With a fake class in `gateways.sms`, the SMS OTP goes to that class (number and code) and no HTTP request is made. The same for `gateways.whatsapp`.
- A class that doesn't implement `OtpGateway` is refused with a `TypeError`.

On the old code the test can't load (no interface, no config key). The repo suite still passes (75 tests, Laravel 13), and RABC-laravel was not changed.

### #39: Every SMTP settings read ran 6 schema queries (🟡)

**Problem:**
- `EmailOtpSmtpSettings::resolve()` called `Schema::hasTable` and then `Schema::hasColumn` 5 times (`host`, `port`, `encryption`, `from_address`, `from_name`). `isConfigured()` did `hasTable` plus 3 more `hasColumn`.
- These checks supported an old table without those columns, but the package migration always creates them.
- On SQLite each `hasColumn` costs 2 queries, so one `resolve()` ran **12 queries** for one row. Email OTP login calls `isConfigured()` and `resolve()` several times, and so does the settings page.
- `AuthSettingController::updateSmtpSettings()` had the same 5 `hasColumn` checks. It also copied the SMTP host, from address and from name into the SMS-style columns `url`, `sender_id` and `template`, which nothing reads.

**What changed:**

| File | Before | After |
|---|---|---|
| `src/Support/EmailOtpSmtpSettings.php` | `hasTable` + 5 `hasColumn`, with old-column fallbacks (`url`, `sender_id`, `template`) | A new `saved()` method loads the SMTP row with one query. `resolve()` reads `host`, `port`, `encryption`, `from_address`, `from_name`, `username`, `password` from it, each falling back to the app's mail config. `isConfigured()` uses the same row. The `Schema` import was removed. |
| `src/Http/Controllers/AuthSettingController.php` (`updateSmtpSettings`) | 5 `hasColumn` checks; also wrote `url`, `sender_id`, `template` | One `fill([...])` with the real columns. The `Schema` import was removed. |

The `try/catch` in `saved()` remains, so a table that isn't migrated yet still gives the app's mail config instead of an error.

**Checked:** scratchpad `SmtpSettingsNoSchemaTest` (5 tests):
- `resolve()` with a saved row returns the saved values, using exactly 1 query and none against `sqlite_master` or `pragma`.
- With nothing saved it returns the app's mail config, again with 1 query.
- `isConfigured()` uses 1 query and is true only with host, port and from address.
- Saving on the settings page (`updateSmtpSettings`) runs no schema queries and stores the real columns. `url`, `sender_id` and `template` stay empty, and `getSmtpSettings` returns what was saved.
- `Schema::` appears nowhere in these two files.

On the old code all 5 fail (one `resolve()` took 12 queries). The repo suite still passes (75 tests, Laravel 13), and RABC-laravel was not changed.

### #40: The installed project still depended on the package (🔴)

**Problem:**
- `rbac:install` copied the controllers and models into `app/`, but the copies still used package code: `use Parth\LaravelRbacSuite\Support\...`, `Services\...`, `Traits\HasRbacUser`, the `RbacSuite` facade, and `RbacModelResolver` / `RbacControllerResolver` to find classes.
- The views called helpers from the package's `src/helpers.php` (`rbac_view_name()`, `rbac_asset()`), with a fallback to the `rbac-suite::` view namespace, and the assets were in `public/vendor/rbac-suite`.
- Spatie used the package `Role` / `Permission`, and migrations recorded their changes in the package's `SchemaTracker` table.
- So the project was never really "its own": `composer remove pinal-paramsoftware/laravel-rbac-suite` broke every page. The goal was the Laravel Breeze way: install copies the code once, then the package can go.

**What changed:**

| File | Before | After |
|---|---|---|
| `src/Console/Commands/InstallCommand.php` | Published with the `rbac-suite` tag; controllers/models copied with config entries pointing at them | Copies every folder itself and rewrites the namespaces: `Http\Controllers` → `App\Http\Controllers\Rbac`, `Models` / `Contracts` / `Rules` / `Services` / `Support` / `Traits` → `App\...`, seeders → `Database\Seeders`. Fails if any `Parth\LaravelRbacSuite` is left. Copies views to `resources/views`, assets to `public/assets`, `routes/web.php`, config, migrations. Publishes Spatie's config and points it at `App\Models\Role` / `Permission`. Runs `composer require` for the packages the code uses. Ends with "you can remove the package". |
| `stubs/User.php` (new) + `copyUserModel()` in `InstallCommand` | You had to open `app/Models/User.php` and add the trait yourself; install only printed a reminder | Install replaces Laravel's default `User.php` with one using `App\Traits\HasRbacUser` and the extra fields (`mobile_number`, `address`, `is_active`). If it already uses `HasRbacUser` it is kept, unless `--force` |
| `src/RbacSuiteServiceProvider.php` | Merged config, loaded views/migrations, publish tag, Blade directive, middleware aliases, facade binding, Spatie model setup | Only registers `rbac:install` |
| `src/RbacSuite.php` + `src/Facades/RbacSuite.php` | Facade + service class with `controller()`, `model()`, `view()`, `VERSION` | `src/Support/RbacSuite.php`, a plain class with static methods (`userModel`, `guard`, `dashboardUrl`, `otpGateway`, `adminRoleName`, `isAdmin`); copied to `App\Support\RbacSuite` |
| `src/helpers.php`, `src/Support/RbacAsset.php`, `RbacViewResolver.php`, `RbacControllerResolver.php`, `RbacModelResolver.php`, `SchemaTracker.php`, `stubs/seeders/*` | Package-only helpers and resolvers | Deleted |
| Controllers, services, rules, support classes, `HasRbacUser` | `rbac_view(...)`, `RbacModelResolver::resolve('user_device')`, ... | `view(...)`, `UserDevice::query()`, ... : the classes are used directly |
| Views | `@extends(rbac_view_name('layouts.master'))`, `rbac_asset('css/app.css')` | `@extends('layouts.master')`, `asset('assets/css/app.css')` |
| `config/rbac-suite.php` | `controllers`, `models`, `assets_prefix`, `load_migrations` | Removed; logos are `/assets/images/...` |
| 8 migrations | `down()` asked `SchemaTracker` what to drop | `down()` drops its own tables / columns |
| `composer.json` | `autoload.files: src/helpers.php`, `RbacSuite` alias | Both removed |
| `tests/` | Tests for publish tags, resolvers, helpers, `SchemaTracker` | Rewritten as install tests: all files copied, no `Parth\` left in any of them, `App\` namespaces, `config/permission.php` uses `App\Models`, `composer require` ran, existing files kept unless `--force`, every `asset('assets/...')` exists |

The test run caught one more bug: new Spatie versions write `use Spatie\Permission\Models\Role;` + `Role::class` in `config/permission.php`, so replacing only `Spatie\...\Role::class` did nothing. Install now replaces the class name, which covers both forms.

**Checked (1):** scratchpad `ProjectNativeInstallTest` (fresh Testbench app with Laravel's default `User` model):
- `rbac:install` succeeds; none of the 111 installed files contains `Parth\`.
- All 38 copied `App\...` classes load.
- `login` is handled by `App\Http\Controllers\Rbac\Auth\LoginController`; `/` redirects to `/login`; the seeded admin logs in and has `App\Models\Role` "Admin".
- `/dashboard`, `/roles`, `/permissions`, `/auth-settings`, `/master/user` all return 200.
- Those requests loaded **0** package classes: the project runs on its own code.

**Checked (2):** a real new Laravel 13 project (`laravel new`, SQLite), package added from a local path repository:
- `php artisan rbac:install` ran a real `composer require`: Spatie, laravel/ui, Yajra, google2fa, bacon-qr-code are in the project's `composer.json`.
- `app/Models/User.php` now uses `HasRbacUser`; no `Parth\` in any installed file; running install again changed nothing.
- `composer remove pinal-paramsoftware/laravel-rbac-suite`: the package is gone from `vendor/`, `route:list` still shows 73 routes.
- In the browser flow: `/` → `/login` (200, CSS 200, captcha image) → admin login → `/dashboard`, `/roles`, `/roles/create`, `/permissions`, `/master/user`, `/auth-settings` all 200. The users list (Yajra AJAX) returns JSON; creating a user saves mobile, address, active and the `Admin` role (`App\Models\Role`).

The repo suite passes (70 tests, 856 assertions, Laravel 13). Only the package was changed.
---
### #41: The installed project was full of the package's name (🟠)

**Problem:**
- Controllers went into `app/Http/Controllers/Rbac/` (`App\Http\Controllers\Rbac`), not the normal `app/Http/Controllers/`.
- Install copied `config/rbac-suite.php` and `App\Support\RbacSuite`. Every controller, model, migration and seeder asked them for values that never change in a project: the admin role name, the default role, the guard, the user model, the table names, the dashboard route, the mobile number rule and the OTP gateway classes.
- Installed names still said "rbac": `HasRbacUser`, `RbacSuiteDatabaseSeeder`, `2026_01_01_000001_create_rbac_permissions_tables.php` (and 7 more), mailer `rbac_smtp`, route `rbac.root`, "Welcome to RBAC", `from_name` "RBAC Suite", comments in `routes/web.php`.
- The package stayed in the project's `composer.json`; install only printed "you can remove the package".

**What changed:**

| File | Before | After |
|---|---|---|
| `src/Console/Commands/InstallCommand.php` | Controllers → `App\Http\Controllers\Rbac` in `app/Http/Controllers/Rbac`; copied `config/rbac-suite.php` and loaded it; seeded `RbacSuiteDatabaseSeeder`; read user model / guard / admin role from the config; printed "You can remove the package" | Controllers → `App\Http\Controllers` in `app/Http/Controllers`; no config load; seeds `AccessControlSeeder`; constants `USER_MODEL`, `ADMIN_ROLE`, `SEEDER`, `PACKAGE_NAME`; new last step `removePackage()` runs `composer remove pinal-paramsoftware/laravel-rbac-suite` when the project requires it (prints the command if composer fails); messages without "RBAC" |
| `config/rbac-suite.php`, `src/Support/RbacSuite.php` | Config file + helper with `userModel()`, `guard()`, `dashboardUrl()`, `otpGateway()`, `adminRoleName()`, `isAdmin()` | Deleted |
| `src/Models/Role.php` | `config('rbac-suite.roles.admin_name', 'Admin')` | `public const ADMIN = 'Admin'`, `public const USER = 'User'`; every controller, seeder, model and view uses `Role::ADMIN` / `Role::USER` |
| 6 models (`AuthSetting`, `PasswordRule`, `AuthProviderSetting`, `EmailLoginOtp`, `UserTwoFactor`, `UserDevice`) | `getTable()` read `rbac-suite.tables.*`; relations used `RbacSuite::userModel()` | `protected $table = '...'`; `belongsTo(User::class)` |
| All controllers | `RbacSuite::userModel()::find(...)`, `RbacSuite::dashboardUrl()`, `config('rbac-suite.guard')`, `config('rbac-suite.mobile_number_regex')` | `User::find(...)`, `route('dashboard')`, `'web'`, `MOBILE_NUMBER_REGEX` constant (Login, Register, User controllers) |
| `src/Http/Controllers/Auth/LoginController.php` | `RbacSuite::otpGateway('sms')` read `rbac-suite.gateways` | `$this->otpGateway('sms')`: a protected method returning `MobileOtpSmsGatewayService` / `WhatsAppOtpGatewayService`; override it to use your own provider |
| Migrations 000002, 000006–000008 | `getUsersTable()` asked the user model / config | `return 'users';` |
| Migration file names | `create_rbac_permissions_tables`, `add_rbac_columns_to_users_table`, `create_rbac_*_table` | `create_permission_tables`, `add_access_columns_to_users_table`, `create_*_table` |
| `src/Traits/HasRbacUser.php` | `trait HasRbacUser` (`initializeHasRbacUser`, `bootHasRbacUser`) | `src/Traits/HasRoleAccess.php`, `trait HasRoleAccess`; `stubs/User.php` uses it |
| `database/seeders/RbacSuiteDatabaseSeeder.php` | `RbacSuiteDatabaseSeeder` | `AccessControlSeeder.php` |
| `src/Support/EmailOtpSmtpSettings.php` | `MAILER = 'rbac_smtp'` | `MAILER = 'otp_smtp'` |
| `routes/web.php` | `->name('rbac.root')`; comments "RBAC Suite", "app/Http/Controllers/Rbac" | `->name('root')`; plain comments |
| Views `dashboard`, `layouts/footer`, `layouts/title-meta`, `roles/index`, `roles/edit` | "Welcome to RBAC", `config('rbac-suite.brand.name', 'RBAC Suite')`, admin name from config | `config('app.name')`, `Role::ADMIN` |
| `DefaultAuthProviderSettingsSeeder` | `'from_name' => 'RBAC Suite'` | `'from_name' => config('app.name')` |
| `src/Contracts/OtpGateway.php`, `RbacSuiteServiceProvider` docblocks | "set the class in rbac-suite.gateways", "it can be removed" | "return your class from `LoginController::otpGateway()`", "then removes this package" |
| `tests/` (existing files only) | Loaded `config/rbac-suite.php`; read `rbac-suite.user_model`; expected `app/Http/Controllers/Rbac/...` and "Welcome to RBAC" | Use `App\Models\User`, `app/Http/Controllers/...`, the app name; install test checks no `Rbac` folder, no `RbacSuite.php`, no `rbac-suite.php`, and that `composer remove` ran |

Not renamed on purpose: the `rbac:install` command and `RbacSuiteServiceProvider`. They are package-only and are not copied into the project, and they go away with the package.

**Checked:**
- `php -l` on every changed file: no errors.
- Repo suite (isolated copy): **71 tests, 852 assertions, OK** (Laravel 13).
- Fresh Testbench install dumped to the scratchpad: controllers are in `app/Http/Controllers` and `app/Http/Controllers/Auth`; `grep -ri rbac` over `app`, `config`, `database`, `resources/views` and `routes` finds nothing; the migrations are `create_permission_tables` ... `create_user_devices_table`; the seeder is `AccessControlSeeder`.

Only the package was changed.
---
### #42: No themed 404 page (🟡)

**Problem:**
- RABC-laravel shows a 404 page in the theme (image, "Sorry, page not found", button back to the dashboard). An installed project showed Laravel's plain 404 page.
- The RABC page could not be copied as it was: it links to `route('home')`, which the package does not have, and has placeholder text ("It will be as simple as Occidental").

**What changed:**

| File | Before | After |
|---|---|---|
| `resources/views/errors/404.blade.php` (new) | No file: Laravel's default 404 | The RABC page, extending `layouts.master-without-nav`; button goes to `route('dashboard')`; real text "The page you are looking for does not exist or has been moved." |
| `resources/assets/images/404-error.png` (new) | Missing | Copied from RABC-laravel (135 KB); install copies it to `public/assets/images/` |
| `README.md` | "All 35 Blade templates" | 36, with `errors/404.blade.php` in the tree |

Everything else that is only in RABC-laravel was checked and left out on purpose: `/clear` (clears caches without login), `/index/{locale}` + `Localization` middleware (not registered), `/formsubmit` (theme demo), `HomeController::changePassword` (not used by any page), `RoleMaster` (its controller does not exist), the Laravel 10 middleware and providers (not loaded by Laravel 11+), the demo layouts, `UserTwoFactorSeeder` and `DummyUserSeeder` (demo data). The database the migrations build is the same as RABC-laravel's (checked table by table on SQLite).

**Checked:**
- Fresh install: `GET /does-not-exist` returns 404 with "Sorry, page not found" and the image `assets/images/404-error.png` exists.
- Repo suite passes.

Only the package was changed.
### #43: Three package files have different names from RABC-laravel (🟡)

**Problem:**
- The package and the admin panel (RABC-laravel) do the same job in three files but name them differently, so the two codebases do not look the same.

**What changed:**

| Package file | Before | After (same as RABC-laravel) |
|---|---|---|
| User controller | `Http/Controllers/UserController.php` | `Http/Controllers/Master/UserController.php` (`App\Http\Controllers\Master`) |
| Base controller | `Http/Controllers/BaseController.php` | `Http/Controllers/Controller.php` |
| Dashboard controller | `Http/Controllers/DashboardController.php` | `Http/Controllers/HomeController.php` |
| `routes/web.php` | Imports the three old names | Imports `Master\UserController`, `HomeController`; all controllers extend `Controller` |
| `PublishingAndCustomizationTest` | Looks for `DashboardController` | Looks for `HomeController` |
| `README.md` | `class DashboardController extends BaseController` | `class HomeController extends Controller` |

Route names and URLs are unchanged. The install copies `Master/UserController.php` too (the namespace becomes `App\Http\Controllers\Master`). A project that already has its own `Controller.php` keeps it (the controllers do not use anything from the base class).

**Checked:**
- `php -l` on every changed file; repo suite passes (71 tests).
- Fresh install: `app/Http/Controllers` has `Controller`, `HomeController`, `Master/UserController`; no `Parth\LaravelRbacSuite` and no `BaseController` or `DashboardController` left.

Only the package was changed.

### #44: An Admin user could be deleted (🟠)

**Problem:**
- RABC-laravel blocks deleting an Admin user (403, "Admin users cannot be deleted."). The package did not: a user with `user-delete` could delete any user, including the Admin. Found while trying the package code in RABC-laravel (`UserMasterTest::test_user_with_delete_permission_cannot_delete_admin` failed).

**What changed:**

| File | Before | After |
|---|---|---|
| `Master/UserController::destroy()` | Only blocked deleting your own account | Also returns 403 (JSON) or aborts 403 when the target is an Admin |

**Checked:**
- The RABC-laravel test above passes with the package code. Repo suite passes (71 tests).

Only the package was changed.

---

### #45: The package code is replaced with the code of RABC-laravel (🟠)

**Problem:**
- RABC-laravel is the admin panel that was fixed and tested, and the package is meant to be the base of that project. But the package code was not the same: controllers, models, services, support classes, views and `routes/web.php` all differed. A project installed from the package did not look or work exactly like RABC-laravel (for example the Admin role could be renamed with only `role-edit`, and the home page was `/dashboard` with a different route name).

**What changed:**

| Part | Before | After |
|---|---|---|
| Controllers (`src/Http/Controllers`) | Package version | The RABC-laravel files, with only the namespace changed to `Parth\LaravelRbacSuite\...` (the install command changes it back to `App\...`) |
| Models, services, support classes, rules, contract | Package version | The RABC-laravel files, same namespace change. `User` is not copied by this: it comes from `HasRoleAccess` as before |
| Views (`resources/views`) | Package version | The RABC-laravel views. New: `index.blade.php` (home page), `permissions/show.blade.php` |
| Assets (`resources/assets`) | 55 files differed | The RABC-laravel files |
| `routes/web.php` | `/` redirect (`root`), `dashboard` route | The RABC-laravel routes: `/` is `home` and needs `dashboard-view`, plus `/clear`, `/change-password`, `index/{locale}` |
| Login, register and password routes | Written out one by one | Still written out one by one. RABC-laravel uses `Auth::routes()`, which needs the `laravel/ui` package. A plain Laravel project does not have it, so every page would fail |
| Extra package files that RABC-laravel does not have | `Models/Role`, `Models/Permission`, `Traits/HasRoleAccess`, `Traits/ResolvesEncryptedId`, and a `stubs/User.php` with `HasRoleAccess` | Removed. Controllers and seeders use Spatie's `Role` and `Permission`. `stubs/User.php` is the RABC-laravel User model. `InstallCommand` no longer copies `Traits` or points `config/permission.php` at copied models |
| `Localization` middleware | Not in the package, so the language switch (`index/{locale}`) saved the language but no page used it | `src/Http/Middleware/Localization.php` is copied to `app/Http/Middleware/` and `rbac:install` adds it to the web group in `bootstrap/app.php` (skipped if already there; a warning is shown if `bootstrap/app.php` has a custom middleware block) |
| Home page for a visitor who is not logged in | `/` had only `can:dashboard-view`, so a logged-out visitor got `403 This action is unauthorized` | `/` has `auth` before `can:dashboard-view`, so the visitor is sent to `/login` (same change in RABC-laravel) |
| `php artisan migrate:fresh --seed` on an installed project | Seeded nothing: `--seed` runs `DatabaseSeeder`, which in a plain Laravel project is empty, so there was no admin user, role or permission | The package has a `DatabaseSeeder` that calls `AccessControlSeeder`. `rbac:install` replaces the default empty one (a `DatabaseSeeder` that already calls other seeders is kept and a warning says to add the call). No custom command is needed |
| Scripts the views load (found by comparing a new install, `my-app`, with RABC-laravel) | `libs/apexcharts`, `libs/jszip`, `libs/pdfmake` and `js/pages/dashboard.init.js` were not in the package, so the home page chart and the table export buttons returned 404 | Copied from RABC-laravel into `resources/assets` (the install copies them to `public/assets`) |
| SMS gateway settings at boot | RABC-laravel calls `MobileOtpSmsSettings::apply()` in `AppServiceProvider::boot()`; an installed project did not | `rbac:install` adds that call to `AppServiceProvider::boot()` (skipped if already there; a warning is shown if `boot()` is not the empty default) |
| Removed files | `RootRedirectController`, `VerificationController`, `dashboard.blade.php`, `auth/verify.blade.php`, `auth/two-factor.blade.php` | RABC-laravel does not have or use them |
| `InstallCommand` | Looked for `RootRedirectController` to see if routes were installed; printed `/dashboard` | Looks for `HomeController`; prints `/` |
| Old tests | Used route `dashboard`, `RootRedirectController`, `CODE_SIGNUP_REGISTRATION` | Use route `home`, view `index`, `CODE_REGISTRATION`. No new test files were added |

**Checked:**
- Repo suite passes (71 tests).
- A fresh install into a plain Laravel project was compared with RABC-laravel: every controller, model, service, support class, rule, contract and view is identical, including `User`. Only `routes/web.php` differs, in the login, register and password lines described above. The package has no file that RABC-laravel lacks (apart from the install command, migrations, seeders and config that every package needs).

**Not solved:**
- `RoleMaster` and the unused `horizontal` layout of RABC-laravel were not copied (they no longer exist there).

---

## Testing in a fresh Laravel project

Add any new problem you find to section H below, with the steps to reproduce it.

### 1. Install
- [ ] `composer create-project laravel/laravel rbac-test` (Laravel 11, 12 and 13 if possible)
- [ ] Set the database in `.env`
- [ ] `composer require pinal-paramsoftware/laravel-rbac-suite` (or a local path repository)
- [ ] `php artisan rbac:install`: no errors or warnings
- [ ] `app/Models/User.php` uses `HasRoleAccess` and the package is gone from `composer.json`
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
- [ ] Edit `routes/web.php`: the change takes effect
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
| 34 | 🟠 | ✅ | `/` still shows Laravel's welcome page after install, not the login page as the README says. The installer only prints a notice and leaves `Route::get('/')` in `routes/web.php`. | Fresh install, open `/`: 200 with title "Laravel". |
| 27 | 🟠 | ✔ confirmed | Confirmed at runtime: `/captcha` returns PNG bytes with `Content-Type: text/html`. | `curl -I /captcha` |

Found by running the RABC-laravel test suite against the package code (branch `vishvesh/fix-the-package-code`):

| # | Sev | Status | Issue | Steps to reproduce |
|---|---|---|---|---|
| 35 | 🔴 | ✅ | **Restoring a deleted user never works.** `restore()` checks `method_exists($userClass, 'onlyTrashed')`, which is always false: `onlyTrashed` is a query macro from `SoftDeletingScope`, not a model method. Every restore returns 404 "Restore not supported on this model". `show()` has the same bug with `withTrashed`, and `index()` never loads deleted users or `deleted_at`. So the whole soft-delete/restore feature is dead. | Delete a user, then `POST master/user/{id}/restore` returns 404. `UserController.php:474`, `:275`, `:38` |
| 36 | 🔴 | ✅ | **Email OTP overrides the app's mailer.** `EmailOtpSmtpSettings::apply()` always sets `mail.default = 'smtp'`. Apps using SES, Mailgun, Postmark, sendmail, `log` or `array` (tests) are switched to SMTP, so the Mailgun/sendmail checks in `EmailOtpMailConfiguration::validate()` can never run. When SMTP isn't set in the DB, email-OTP login fails and returns to `/login`. The override also stays for the rest of the request, so any other mail sent afterwards goes through SMTP too. | Set `MAIL_MAILER=log` (or `array` in tests), enable Email OTP, log in: you are sent back to `/login`. 14 tests fail on this. `src/Support/EmailOtpSmtpSettings.php:108` |
| 37 | 🟠 | ✅ | **Redirect after register, password reset, confirm or verify points to a route that doesn't exist.** The Register, ResetPassword, ConfirmPassword and Verification controllers use `config('rbac-suite.routes.home', 'home')`, but the config has no `routes.home` key and the package's route is named `dashboard`. They all fall back to `/`, which costs an extra redirect, and setting the home page isn't documented. | Register a user: redirected to `/` instead of `/dashboard`. |
| 38 | 🟡 | ✅ | The SMS and WhatsApp gateways are resolved with `app(ConcreteClass::class)`, with no interface or config key. A project can only swap the provider by binding over the package's class, and that isn't documented. | `LoginController.php:1660`, `:1684` |
| 39 | 🟡 | ✅ | `EmailOtpSmtpSettings::resolve()` runs `Schema::hasTable` plus 5 `Schema::hasColumn` calls on every call (each login and each settings page) to support old column names. | `src/Support/EmailOtpSmtpSettings.php:36-53` |
| 40 | 🔴 | ✅ | **The installed project still depends on the package.** `rbac:install` copied the controllers and models, but they extended and imported `Parth\LaravelRbacSuite\...` classes (services, support classes, traits, the `RbacSuite` facade), the views called `rbac_view_name()` / `rbac_asset()` from `src/helpers.php`, the assets were under `public/vendor/rbac-suite`, and Spatie used the package `Role`/`Permission`. `composer remove` breaks the app. | Install, then search `app/`, `routes/` and `resources/views/` for `Parth\`: many hits. `composer remove` the package: every page fails with "Class not found" or "Call to undefined function rbac_asset()". |
| 41 | 🟠 | ✅ | **The installed project is still full of the package's name.** After install there is an `app/Http/Controllers/Rbac/` folder, `config/rbac-suite.php`, `App\Support\RbacSuite`, `HasRbacUser`, `RbacSuiteDatabaseSeeder`, `create_rbac_*` migrations, an `rbac_smtp` mailer, an `rbac.root` route and "Welcome to RBAC" on the dashboard. The package also stays in `composer.json` until you remove it yourself. A project made from it does not look like a normal project (RABC-laravel). | Install, then `grep -ri rbac app config database resources/views routes`: many hits. `composer.json` still requires the package. |
| 42 | 🟡 | ✅ | A wrong URL shows Laravel's plain 404 page instead of a page in the theme. RABC-laravel has `errors/404.blade.php`; the package does not, and the `404-error.png` image was not in the package assets. | Install, open `/does-not-exist`: Laravel's default "404 Not Found" page. |
| 43 | 🟡 | ✅ | `UserController`, `BaseController` and `DashboardController` had different names from RABC-laravel (`Master/UserController`, `Controller`, `HomeController`). | `src/Http/Controllers/` |
| 44 | 🟠 | ✅ | A user with `user-delete` could delete an Admin user (RABC-laravel blocks it with 403). | `Master/UserController::destroy()` |
| 45 | 🟠 | ✅ | The package code was not the same as the admin panel (RABC-laravel), which is the fixed base. Controllers, models, services, views and routes differed. | Compare `src/`, `resources/views`, `routes/web.php` with RABC-laravel |
