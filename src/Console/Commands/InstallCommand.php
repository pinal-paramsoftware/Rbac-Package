<?php

namespace Parth\LaravelRbacSuite\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Parth\LaravelRbacSuite\Support\RbacSuite;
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
    protected $description = 'Install the RBAC Suite into your project: copy all code, run migrations and seed roles, permissions and the admin user';

    /**
     * Package namespace => project namespace. Every copied PHP file is rewritten with this
     * list, so the project code never refers to the package.
     *
     * @var array<string, string>
     */
    protected const NAMESPACES = [
        'Parth\\LaravelRbacSuite\\Http\\Controllers' => 'App\\Http\\Controllers\\Rbac',
        'Parth\\LaravelRbacSuite\\Database\\Seeders' => 'Database\\Seeders',
        'Parth\\LaravelRbacSuite\\Contracts' => 'App\\Contracts',
        'Parth\\LaravelRbacSuite\\Models' => 'App\\Models',
        'Parth\\LaravelRbacSuite\\Rules' => 'App\\Rules',
        'Parth\\LaravelRbacSuite\\Services' => 'App\\Services',
        'Parth\\LaravelRbacSuite\\Support' => 'App\\Support',
        'Parth\\LaravelRbacSuite\\Traits' => 'App\\Traits',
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
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('====================================================');
        $this->info('  Laravel RBAC Suite — Enterprise Access Control');
        $this->info('====================================================');
        $this->newLine();

        // Step 1: copy all code into the project, with the project's own namespaces
        $package = dirname(__DIR__, 3);

        $this->line('Copying the RBAC code into your project...');
        $this->copyDirectory($package.'/src/Http/Controllers', app_path('Http/Controllers/Rbac'));
        foreach (['Contracts', 'Models', 'Rules', 'Services', 'Support', 'Traits'] as $folder) {
            $this->copyDirectory($package.'/src/'.$folder, app_path($folder));
        }
        $this->copyDirectory($package.'/config', config_path());
        $this->copyDirectory($package.'/database/migrations', database_path('migrations'));
        $this->copyDirectory($package.'/database/seeders', database_path('seeders'));
        $this->copyDirectory($package.'/resources/views', resource_path('views'));
        $this->copyDirectory($package.'/resources/assets', public_path('assets'));
        $this->copyRoutes($package.'/routes/web.php');
        $this->copyUserModel($package.'/stubs/User.php');
        $this->configurePermissionModels();
        $this->requireComposerPackages();

        // The files above are new: use them in this run too
        config([
            'rbac-suite' => require config_path('rbac-suite.php'),
            'auth-pipeline' => require config_path('auth-pipeline.php'),
        ]);

        // Check host application user model non-destructively
        $this->checkUserModelIntegration();

        // Step 2: create the tables
        $this->newLine();
        $this->line('Running database migrations...');
        $this->call('migrate', ['--force' => true]);

        // Step 3: roles, permissions, settings and the default admin user
        $this->newLine();
        $this->line('Seeding initial RBAC roles, permissions, and default admin user...');
        $this->call('db:seed', [
            '--class' => 'Database\\Seeders\\RbacSuiteDatabaseSeeder',
            '--force' => true,
        ]);

        // Post-seed verification of model_has_roles
        $this->verifyAdminRoleAssignment();

        $this->newLine();
        $this->info('Laravel RBAC Suite installation completed successfully!');
        $this->newLine();
        $this->line('Default Administrator Account:');
        $this->line('  • Email:    admin@gmail.com');
        $this->line('  • Password: password');
        $this->line('  • Role:     Admin (granted all 20 package permissions)');
        $this->warn('  CRITICAL: You must change the default password immediately after first login!');
        $this->newLine();
        $this->line('Next steps:');
        $this->line('  1. Open the login screen at: /login or root URL /');
        $this->line('  2. Land on your RBAC Dashboard at: /dashboard');
        $this->line('  3. Access the administrative panel at: /auth-settings');
        $this->line('  4. All code is now in your project. You can remove the package: composer remove pinal-paramsoftware/laravel-rbac-suite');

        return Command::SUCCESS;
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
     * All RBAC routes live in routes/web.php. A fresh Laravel web.php (only the welcome page)
     * is replaced once; after that it is yours to edit and is only replaced with --force.
     */
    protected function copyRoutes(string $from): void
    {
        $target = base_path('routes/web.php');

        if (File::exists($target) && str_contains(File::get($target), 'RootRedirectController') && ! $this->option('force')) {
            $this->line('  Skipped (already has the RBAC routes): routes/web.php');

            return;
        }

        File::ensureDirectoryExists(dirname($target));
        File::put($target, $this->toProjectNamespaces(File::get($from), $from));
        $this->line('  routes/web.php now has all RBAC routes.');
    }

    /**
     * The fresh Laravel User model has no roles. It is replaced once with the RBAC User model
     * (HasRbacUser trait and the extra fields); after that it is yours and only --force replaces it.
     */
    protected function copyUserModel(string $from): void
    {
        $target = app_path('Models/User.php');

        if (File::exists($target) && str_contains(File::get($target), 'HasRbacUser') && ! $this->option('force')) {
            $this->line('  Skipped (already uses HasRbacUser): app/Models/User.php');

            return;
        }

        File::ensureDirectoryExists(dirname($target));
        File::copy($from, $target);
        $this->line('  app/Models/User.php now uses the HasRbacUser trait.');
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
     * Spatie must use the copied Role and Permission models (app/Models).
     * config/permission.php is published and pointed at them.
     */
    protected function configurePermissionModels(): void
    {
        $this->callSilently('vendor:publish', ['--tag' => 'permission-config']);

        // Spatie writes the models either as "use Spatie\...\Role;" + "Role::class"
        // or as "Spatie\...\Role::class": replacing the class name covers both.
        $file = config_path('permission.php');
        if (File::exists($file)) {
            File::put($file, str_replace(
                ['Spatie\\Permission\\Models\\Role', 'Spatie\\Permission\\Models\\Permission'],
                ['App\\Models\\Role', 'App\\Models\\Permission'],
                File::get($file)
            ));
            $this->line('  config/permission.php now uses App\\Models\\Role and App\\Models\\Permission.');
        }

        // The same models for the rest of this run (seeding)
        config([
            'permission.models.role' => 'App\\Models\\Role',
            'permission.models.permission' => 'App\\Models\\Permission',
        ]);
        app(PermissionRegistrar::class)->setRoleClass('App\\Models\\Role');
        app(PermissionRegistrar::class)->setPermissionClass('App\\Models\\Permission');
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

        $this->line('Adding the packages the RBAC code uses to composer.json...');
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
        $userClass = RbacSuite::userModel();

        if (! class_exists($userClass)) {
            $this->comment("Notice: Configured user model [{$userClass}] not yet loaded or does not exist.");

            return;
        }

        $traits = class_uses_recursive($userClass);

        $hasRbacUser = in_array('App\\Traits\\HasRbacUser', $traits, true);
        $hasSpatieRoles = in_array('Spatie\\Permission\\Traits\\HasRoles', $traits, true);

        if ($hasRbacUser) {
            $this->info("✓ User model [{$userClass}] incorporates HasRbacUser trait.");
        } elseif ($hasSpatieRoles) {
            $this->info("✓ User model [{$userClass}] incorporates Spatie HasRoles trait.");
        } else {
            $this->newLine();
            $this->warn("! Action Required: User model [{$userClass}] requires role capabilities.");
            $this->line('  Please add the HasRbacUser or HasRoles trait to your model:');
            $this->line('  use App\\Traits\\HasRbacUser;');
            $this->line('  // or use Spatie\\Permission\\Traits\\HasRoles;');
            $this->newLine();
        }
    }

    /**
     * Verify that the Admin user and model_has_roles row exist after seeding.
     */
    protected function verifyAdminRoleAssignment(): void
    {
        $guard = config('rbac-suite.guard', 'web');
        $adminRoleName = config('rbac-suite.roles.admin_name', 'Admin');
        $userClass = RbacSuite::userModel();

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
