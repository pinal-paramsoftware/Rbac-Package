<?php

namespace Parth\LaravelRbacSuite\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

class InstallCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rbac:install
                            {--force : Overwrite files that already exist}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Copy the access control code into your project, run migrations, seed roles, permissions and the admin user, then remove this package';

    /**
     * Package namespace => project namespace. Every copied PHP file is rewritten with this
     * list, so the project code never refers to the package.
     *
     * @var array<string, string>
     */
    protected const NAMESPACES = [
        'Parth\\LaravelRbacSuite\\Http\\Controllers' => 'App\\Http\\Controllers',
        'Parth\\LaravelRbacSuite\\Http\\Middleware' => 'App\\Http\\Middleware',
        'Parth\\LaravelRbacSuite\\Database\\Seeders' => 'Database\\Seeders',
        'Parth\\LaravelRbacSuite\\Contracts' => 'App\\Contracts',
        'Parth\\LaravelRbacSuite\\Models' => 'App\\Models',
        'Parth\\LaravelRbacSuite\\Rules' => 'App\\Rules',
        'Parth\\LaravelRbacSuite\\Services' => 'App\\Services',
        'Parth\\LaravelRbacSuite\\Support' => 'App\\Support',
    ];

    /**
     * Packages the copied code uses. They are added to the project's composer.json,
     * so the project keeps them when this package is removed.
     *
     * @var array<string, string>
     */
    protected const PACKAGES = [
        'bacon/bacon-qr-code' => '^2.0 || ^3.0',
        'laravel/ui' => '^4.0',
        'pragmarx/google2fa-laravel' => '^2.0 || ^3.0',
        'spatie/laravel-permission' => '^6.0',
        'yajra/laravel-datatables-oracle' => '^11.0 || ^12.0 || ^13.0',
    ];

    /**
     * This package, removed from the project at the end of the install.
     */
    protected const PACKAGE_NAME = 'pinal-paramsoftware/laravel-rbac-suite';

    /**
     * The user model, admin role and seeder the copied code uses.
     */
    protected const USER_MODEL = 'App\\Models\\User';

    protected const ADMIN_ROLE = 'Admin';

    protected const SEEDER = 'Database\\Seeders\\AccessControlSeeder';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('====================================================');
        $this->info('  Access Control: users, roles, permissions, login');
        $this->info('====================================================');
        $this->newLine();

        // Step 1: copy all code into the project, with the project's own namespaces
        $package = dirname(__DIR__, 3);

        $this->line('Copying the code into your project...');
        $this->copyDirectory($package.'/src/Http/Controllers', app_path('Http/Controllers'));
        $this->copyDirectory($package.'/src/Http/Middleware', app_path('Http/Middleware'));
        $this->registerLocalizationMiddleware();
        $this->registerSmsSettings();
        foreach (['Contracts', 'Models', 'Rules', 'Services', 'Support'] as $folder) {
            $this->copyDirectory($package.'/src/'.$folder, app_path($folder));
        }
        $this->copyDirectory($package.'/config', config_path());
        $this->copyDirectory($package.'/database/migrations', database_path('migrations'));
        $this->prepareDatabaseSeeder();
        $this->copyDirectory($package.'/database/seeders', database_path('seeders'));
        $this->copyDirectory($package.'/resources/views', resource_path('views'));
        $this->copyDirectory($package.'/resources/assets', public_path('assets'));
        $this->copyRoutes($package.'/routes/web.php');
        $this->copyUserModel($package.'/stubs/User.php');
        $this->publishPermissionConfig();
        $this->requireComposerPackages();

        // The config file above is new: use it in this run too
        config(['auth-pipeline' => require config_path('auth-pipeline.php')]);

        // Check host application user model non-destructively
        $this->checkUserModelIntegration();

        // Step 2: create the tables
        $this->newLine();
        $this->line('Running database migrations...');
        $this->call('migrate', ['--force' => true]);

        // Step 3: roles, permissions, settings and the default admin user
        $this->newLine();
        $this->line('Seeding roles, permissions and the default admin user...');
        $this->call('db:seed', [
            '--class' => self::SEEDER,
            '--force' => true,
        ]);

        // Post-seed verification of model_has_roles
        $this->verifyAdminRoleAssignment();

        $this->newLine();
        $this->info('Installation completed successfully!');
        $this->newLine();
        $this->line('Default Administrator Account:');
        $this->line('  • Email:    admin@gmail.com');
        $this->line('  • Password: password');
        $this->line('  • Role:     Admin (granted all 20 package permissions)');
        $this->warn('  CRITICAL: You must change the default password immediately after first login!');
        $this->newLine();
        $this->line('Next steps:');
        $this->line('  1. Open the login screen at: /login or root URL /');
        $this->line('  2. Land on your home page at: /');
        $this->line('  3. Access the administrative panel at: /auth-settings');

        // Step 4: all code is in the project now, so the package is not needed any more
        $this->removePackage();

        return Command::SUCCESS;
    }

    /**
     * Remove this package from the project (composer remove). Runs last: after it the
     * project has only its own code.
     */
    protected function removePackage(): void
    {
        $composerFile = base_path('composer.json');

        if (! File::exists($composerFile)) {
            return;
        }

        $composer = json_decode(File::get($composerFile), true);
        $installed = isset($composer['require'][self::PACKAGE_NAME]) || isset($composer['require-dev'][self::PACKAGE_NAME]);

        if (! $installed) {
            return;
        }

        $this->newLine();
        $this->line('Removing the package (all its code is in your project now)...');
        $result = Process::path(base_path())->timeout(600)->run(['composer', 'remove', self::PACKAGE_NAME]);

        if ($result->failed()) {
            $this->warn('  Could not run composer. Run this yourself:');
            $this->line('  composer remove '.self::PACKAGE_NAME);
        }
    }

    /**
     * Copy every file of a package folder into the project. PHP files get the project's
     * namespaces. A file that already exists is kept, unless --force is given.
     */
    protected function copyDirectory(string $from, string $to): void
    {
        foreach (File::allFiles($from) as $file) {
            $target = $to.'/'.$file->getRelativePathname();

            if (File::exists($target) && ! $this->option('force')) {
                $this->line('  Skipped (already exists): '.$this->relativePath($target));

                continue;
            }

            File::ensureDirectoryExists(dirname($target));

            if ($file->getExtension() === 'php') {
                File::put($target, $this->toProjectNamespaces($file->getContents(), $file->getPathname()));
            } else {
                File::copy($file->getPathname(), $target);
            }
        }
    }

    /**
     * The SMS gateway settings are kept in the database. App\Support\MobileOtpSmsSettings::apply() loads
     * them into config('services.sms_gateway') on every request, so it is called from
     * AppServiceProvider::boot(), as in the admin panel this code comes from.
     */
    protected function registerSmsSettings(): void
    {
        $target = app_path('Providers/AppServiceProvider.php');

        if (! File::exists($target)) {
            return;
        }

        $code = File::get($target);

        if (str_contains($code, 'MobileOtpSmsSettings')) {
            $this->line('  Skipped (already added): MobileOtpSmsSettings in AppServiceProvider');

            return;
        }

        $updated = preg_replace(
            '/(public function boot\(\)(?:: void)?\s*\{)\s*(?:\/\/\s*)?\}/',
            "\$1\n        try {\n            \App\Support\MobileOtpSmsSettings::apply();\n        } catch (\Throwable) {\n            // The database is not ready or not migrated yet\n        }\n    }",
            $code,
            1,
            $count
        );

        if ($count === 0) {
            $this->warn('  Call \App\Support\MobileOtpSmsSettings::apply(); in AppServiceProvider::boot() yourself.');

            return;
        }

        File::put($target, $updated);
        $this->line('  MobileOtpSmsSettings added to AppServiceProvider::boot().');
    }
    /**
     * A fresh Laravel DatabaseSeeder seeds nothing, so php artisan migrate:fresh --seed would leave the
     * tables empty. The default one is replaced by the DatabaseSeeder of this code (it runs the access
     * control seeders). One that already calls other seeders is left alone: add the call yourself.
     */
    protected function prepareDatabaseSeeder(): void
    {
        $target = database_path('seeders/DatabaseSeeder.php');

        if (! File::exists($target) || $this->option('force')) {
            return;
        }

        $code = File::get($target);

        if (str_contains($code, 'AccessControlSeeder')) {
            return;
        }

        if (preg_match('/^\s*\$this->call\(/m', $code)) {
            $this->warn('  database/seeders/DatabaseSeeder.php already calls other seeders: add $this->call(AccessControlSeeder::class); to it.');

            return;
        }

        File::delete($target);
    }
    /**
     * The language switch (index/{locale}) stores the language in the session; this middleware reads
     * it on every web request. It is added to the web group in bootstrap/app.php.
     */
    protected function registerLocalizationMiddleware(): void
    {
        $target = base_path('bootstrap/app.php');

        if (! File::exists($target)) {
            return;
        }

        $code = File::get($target);

        if (str_contains($code, 'Localization')) {
            $this->line('  Skipped (already registered): Localization middleware');

            return;
        }

        $updated = preg_replace(
            '/->withMiddleware\(function \(Middleware \$middleware\)(: void)? \{\s*(\/\/\s*)?\}\)/',
            "->withMiddleware(function (Middleware \$middleware)\$1 {\n        \$middleware->web(append: [\n            \App\Http\Middleware\Localization::class,\n        ]);\n    })",
            $code,
            1,
            $count
        );

        if ($count === 0) {
            $this->warn('  Add \App\Http\Middleware\Localization::class to the web middleware in bootstrap/app.php yourself.');

            return;
        }

        File::put($target, $updated);
        $this->line('  Localization middleware added to bootstrap/app.php.');
    }

    /**
     * All routes live in routes/web.php. A fresh Laravel web.php (only the welcome page)
     * is replaced once; after that it is yours to edit and is only replaced with --force.
     */
    protected function copyRoutes(string $from): void
    {
        $target = base_path('routes/web.php');

        if (File::exists($target) && str_contains(File::get($target), 'HomeController') && ! $this->option('force')) {
            $this->line('  Skipped (already has the routes): routes/web.php');

            return;
        }

        File::ensureDirectoryExists(dirname($target));
        File::put($target, $this->toProjectNamespaces(File::get($from), $from));
        $this->line('  routes/web.php now has all routes.');
    }

    /**
     * The fresh Laravel User model has no roles. It is replaced once with the User model of this
     * code (Spatie HasRoles and the extra fields); after that it is yours and only --force replaces it.
     */
    protected function copyUserModel(string $from): void
    {
        $target = app_path('Models/User.php');

        if (File::exists($target) && str_contains(File::get($target), 'HasRoles') && ! $this->option('force')) {
            $this->line('  Skipped (already uses HasRoles): app/Models/User.php');

            return;
        }

        File::ensureDirectoryExists(dirname($target));
        File::copy($from, $target);
        $this->line('  app/Models/User.php now uses the HasRoles trait.');
    }

    /**
     * Replace the package namespaces with the project's ones.
     */
    protected function toProjectNamespaces(string $code, string $path): string
    {
        $code = str_replace(array_keys(self::NAMESPACES), array_values(self::NAMESPACES), $code);

        if (str_contains($code, 'Parth\\LaravelRbacSuite')) {
            throw new RuntimeException("[{$path}] still refers to the package after copying.");
        }

        return $code;
    }

    /**
     * Publish Spatie's config/permission.php (it keeps Spatie's own Role and Permission models).
     */
    protected function publishPermissionConfig(): void
    {
        $this->callSilently('vendor:publish', ['--tag' => 'permission-config']);
    }

    /**
     * Add the packages the copied code needs to the project's composer.json (composer require).
     */
    protected function requireComposerPackages(): void
    {
        $composerFile = base_path('composer.json');

        if (! File::exists($composerFile)) {
            return;
        }

        $required = json_decode(File::get($composerFile), true)['require'] ?? [];
        $missing = [];
        foreach (self::PACKAGES as $name => $version) {
            if (! isset($required[$name])) {
                $missing[] = $name.':'.$version;
            }
        }

        if ($missing === []) {
            return;
        }

        $this->line('Adding the packages the copied code uses to composer.json...');
        $result = Process::path(base_path())->timeout(600)->run(array_merge(['composer', 'require'], $missing));

        if ($result->failed()) {
            $this->warn('  Could not run composer. Run this yourself:');
            $this->line('  composer require "'.implode('" "', $missing).'"');
        }
    }

    /**
     * Path relative to the project root, for messages.
     */
    protected function relativePath(string $path): string
    {
        return ltrim(str_replace([base_path(), '\\'], ['', '/'], $path), '/');
    }

    /**
     * Inspect the application User model non-destructively and offer guidance.
     */
    protected function checkUserModelIntegration(): void
    {
        $userClass = self::USER_MODEL;

        if (! class_exists($userClass)) {
            $this->comment("Notice: Configured user model [{$userClass}] not yet loaded or does not exist.");

            return;
        }

        $traits = class_uses_recursive($userClass);

        $hasSpatieRoles = in_array('Spatie\\Permission\\Traits\\HasRoles', $traits, true);

        if ($hasSpatieRoles) {
            $this->info("✓ User model [{$userClass}] incorporates Spatie HasRoles trait.");
        } else {
            $this->newLine();
            $this->warn("! Action Required: User model [{$userClass}] requires role capabilities.");
            $this->line('  Please add the HasRoles trait to your model:');
            $this->line('  use Spatie\\Permission\\Traits\\HasRoles;');
            $this->newLine();
        }
    }

    /**
     * Verify that the Admin user and model_has_roles row exist after seeding.
     */
    protected function verifyAdminRoleAssignment(): void
    {
        $guard = 'web';
        $adminRoleName = self::ADMIN_ROLE;
        $userClass = self::USER_MODEL;

        if (! class_exists($userClass)) {
            return;
        }

        $pivotTable = config('permission.table_names.model_has_roles', 'model_has_roles');
        $morphKey = config('permission.column_names.model_morph_key', 'model_id');

        if (! Schema::hasTable($pivotTable) || ! Schema::hasTable('roles') || ! Schema::hasTable('users')) {
            return;
        }

        $adminUser = $userClass::where('email', 'admin@gmail.com')->first();
        $adminRole = DB::table('roles')->where('name', $adminRoleName)->where('guard_name', $guard)->first();

        if (! $adminUser || ! $adminRole) {
            $this->warn('Could not find admin user or admin role for verification.');

            return;
        }

        $pivotExists = DB::table($pivotTable)
            ->where('role_id', $adminRole->id)
            ->where('model_type', $adminUser->getMorphClass())
            ->where($morphKey, $adminUser->getKey())
            ->exists();

        if (! $pivotExists) {
            $this->warn('Role pivot missing in '.$pivotTable.' — performing corrective assignment...');
            DB::table($pivotTable)->insertOrIgnore([
                'role_id' => $adminRole->id,
                'model_type' => $adminUser->getMorphClass(),
                $morphKey => $adminUser->getKey(),
            ]);

            if (app()->bound(PermissionRegistrar::class)) {
                app(PermissionRegistrar::class)->forgetCachedPermissions();
            }
        }

        $this->info('✓ Verified Admin role assigned to '.$adminUser->email.' in '.$pivotTable.' (Role ID: '.$adminRole->id.', Model ID: '.$adminUser->getKey().').');
    }
}
