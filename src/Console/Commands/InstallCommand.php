<?php

namespace Parth\LaravelRbacSuite\Console\Commands;

use Database\Seeders\RbacSuiteDatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Parth\LaravelRbacSuite\Facades\RbacSuite;
use Parth\LaravelRbacSuite\RbacSuiteServiceProvider;

class InstallCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rbac:install
                            {--force : Overwrite files that were already published}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install the RBAC Suite: publish all files, run migrations and seed roles, permissions and the admin user';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('====================================================');
        $this->info('  Laravel RBAC Suite — Enterprise Access Control');
        $this->info('====================================================');
        $this->newLine();

        // Step 1: publish everything (config, routes, views, assets, migrations, seeders)
        $this->line('Publishing all package files [tag: rbac-suite]...');
        $this->call('vendor:publish', [
            '--tag' => 'rbac-suite',
            '--force' => (bool) $this->option('force'),
        ]);

        // Copy the full controller code into app/Http/Controllers/Rbac, so the project can edit it.
        // Only the namespace changes; the copied controllers are used instead of the package ones.
        $this->line('Publishing controllers to app/Http/Controllers/Rbac...');
        $copied = []; // package class => copied class
        foreach (File::allFiles(dirname(__DIR__, 2).'/Http/Controllers') as $file) {
            if ($file->getFilename() === 'BaseController.php') {
                continue;
            }

            $target = app_path('Http/Controllers/Rbac/'.$file->getRelativePathname());

            if (File::exists($target) && ! $this->option('force')) {
                $this->line('  Skipped (already exists): '.$file->getRelativePathname());

                continue;
            }

            $code = str_replace(
                'namespace Parth\\LaravelRbacSuite\\Http\\Controllers',
                'namespace App\\Http\\Controllers\\Rbac',
                $file->getContents()
            );

            // Controllers in the top folder used BaseController from their own namespace without importing it
            if (! str_contains($code, 'use Parth\\LaravelRbacSuite\\Http\\Controllers\\BaseController;')) {
                $code = preg_replace('/^use /m', "use Parth\\LaravelRbacSuite\\Http\\Controllers\\BaseController;\nuse ", $code, 1);
            }

            // The copied controllers use the copied models in app/Models
            $code = str_replace('use Parth\\LaravelRbacSuite\\Models\\', 'use App\\Models\\', $code);

            File::ensureDirectoryExists(dirname($target));
            File::put($target, $code);

            $class = str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
            $copied['Parth\\LaravelRbacSuite\\Http\\Controllers\\'.$class] = 'App\\Http\\Controllers\\Rbac\\'.$class;
        }

        // Copy the full model code into app/Models (like php artisan make:model), so the project can edit it.
        // Only the namespace changes; the package uses these models instead of its own.
        $this->line('Publishing models to app/Models...');
        foreach (File::files(dirname(__DIR__, 2).'/Models') as $file) {
            $target = app_path('Models/'.$file->getFilename());

            if (File::exists($target) && ! $this->option('force')) {
                $this->line('  Skipped (already exists): '.$file->getFilename());

                continue;
            }

            File::ensureDirectoryExists(dirname($target));
            File::put($target, str_replace(
                'namespace Parth\\LaravelRbacSuite\\Models;',
                'namespace App\\Models;',
                $file->getContents()
            ));

            $class = $file->getFilenameWithoutExtension();
            $copied['Parth\\LaravelRbacSuite\\Models\\'.$class] = 'App\\Models\\'.$class;
        }

        // Point config/rbac-suite.php (controllers + models lists) at the copies made above.
        // The package only reads that list, so it is always clear which class runs.
        $configFile = config_path('rbac-suite.php');
        if ($copied && File::exists($configFile)) {
            $config = File::get($configFile);
            foreach ($copied as $packageClass => $appClass) {
                $config = str_replace("=> {$packageClass}::class", "=> {$appClass}::class", $config);
            }
            File::put($configFile, $config);
            $this->line('  config/rbac-suite.php now points to the copied controllers and models.');
        }

        // All package routes live in routes/web.php. A fresh Laravel web.php (only the welcome page)
        // is replaced once; after that it is yours to edit and is never overwritten.
        foreach (RbacSuiteServiceProvider::pathsToPublish(RbacSuiteServiceProvider::class, 'rbac-suite') as $from => $to) {
            if (str_ends_with($from, 'routes/web.php') && ! str_contains(File::get($to), 'RootRedirectController')) {
                File::copy($from, $to);
                $this->line('  routes/web.php now has all RBAC routes.');
            }
        }

        // Check host application user model non-destructively
        $this->checkUserModelIntegration();

        // Step 2: create the tables
        $this->newLine();
        $this->line('Running database migrations...');
        $this->call('migrate', ['--force' => true]);

        // Step 3: roles, permissions, settings and the default admin user
        $this->newLine();
        $this->line('Seeding initial RBAC roles, permissions, and default admin user...');

        $seederClass = class_exists(RbacSuiteDatabaseSeeder::class)
            ? RbacSuiteDatabaseSeeder::class
            : 'Parth\\LaravelRbacSuite\\Database\\Seeders\\RbacSuiteDatabaseSeeder';

        $this->call('db:seed', [
            '--class' => $seederClass,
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

        return Command::SUCCESS;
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

        $hasRbacUser = in_array('Parth\\LaravelRbacSuite\\Traits\\HasRbacUser', $traits, true);
        $hasSpatieRoles = in_array('Spatie\\Permission\\Traits\\HasRoles', $traits, true);

        if ($hasRbacUser) {
            $this->info("✓ User model [{$userClass}] incorporates HasRbacUser trait.");
        } elseif ($hasSpatieRoles) {
            $this->info("✓ User model [{$userClass}] incorporates Spatie HasRoles trait.");
        } else {
            $this->newLine();
            $this->warn("! Action Required: User model [{$userClass}] requires role capabilities.");
            $this->line('  Please add the HasRbacUser or HasRoles trait to your model:');
            $this->line('  use Parth\\LaravelRbacSuite\\Traits\\HasRbacUser;');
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
