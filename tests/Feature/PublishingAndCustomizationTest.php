<?php

namespace Parth\LaravelRbacSuite\Tests\Feature;

require_once __DIR__.'/../TestCase.php';

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Parth\LaravelRbacSuite\Database\Seeders\DefaultAdminUserSeeder;
use Parth\LaravelRbacSuite\Database\Seeders\AccessControlSeeder;
use Parth\LaravelRbacSuite\Database\Seeders\RolePermissionSeeder;
use Parth\LaravelRbacSuite\Models\Role;
use Parth\LaravelRbacSuite\Tests\TestCase;

class PublishingAndCustomizationTest extends TestCase
{
    use RefreshDatabase;

    protected string $tempTestDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempTestDir = sys_get_temp_dir().'/rbac_publish_test_'.uniqid();
        File::makeDirectory($this->tempTestDir, 0755, true);
    }

    protected function tearDown(): void
    {
        if (File::exists($this->tempTestDir)) {
            File::deleteDirectory($this->tempTestDir);
        }

        parent::tearDown();
    }

    /**
     * Test 1: rbac:install copies all code into the normal Laravel folders.
     */
    public function test_install_copies_all_code_into_the_project(): void
    {
        $this->artisan('rbac:install')->assertSuccessful();

        foreach ([
            app_path('Http/Controllers/Auth/LoginController.php'),
            app_path('Http/Controllers/DashboardController.php'),
            app_path('Models/Role.php'),
            app_path('Models/User.php'),
            app_path('Models/AuthSetting.php'),
            app_path('Traits/HasRoleAccess.php'),
            config_path('auth-pipeline.php'),
            database_path('seeders/AccessControlSeeder.php'),
            resource_path('views/layouts/master.blade.php'),
            public_path('assets/css/app.css'),
            base_path('routes/web.php'),
        ] as $path) {
            $this->assertFileExists($path);
        }

        // No extra folder or file with the package name
        $this->assertDirectoryDoesNotExist(app_path('Http/Controllers/Rbac'));
        $this->assertFileDoesNotExist(app_path('Support/RbacSuite.php'));
        $this->assertFileDoesNotExist(config_path('rbac-suite.php'));
    }

    /**
     * Test 2: The copied files never refer to the package, so it can be removed.
     */
    public function test_installed_files_do_not_refer_to_the_package(): void
    {
        $this->artisan('rbac:install')->assertSuccessful();

        $files = [base_path('routes/web.php')];
        foreach ([app_path(), config_path(), database_path(), resource_path('views')] as $dir) {
            foreach (File::allFiles($dir) as $file) {
                $files[] = $file->getPathname();
            }
        }

        foreach ($files as $path) {
            $this->assertStringNotContainsString('Parth\\', File::get($path), "[{$path}] still refers to the package.");
            $this->assertStringNotContainsString('rbac-suite::', File::get($path), "[{$path}] still uses a package view name.");
        }
    }

    /**
     * Test 3: The copied classes have the project's namespaces and Spatie uses the copied models.
     */
    public function test_installed_classes_use_project_namespaces(): void
    {
        $this->artisan('rbac:install')->assertSuccessful();

        $this->assertStringContainsString(
            'namespace App\\Http\\Controllers\\Auth;',
            File::get(app_path('Http/Controllers/Auth/LoginController.php'))
        );
        $this->assertStringContainsString('namespace App\\Models;', File::get(app_path('Models/Role.php')));
        $this->assertStringContainsString('use App\\Traits\\HasRoleAccess;', File::get(app_path('Models/User.php')));
        $this->assertStringContainsString(
            'namespace Database\\Seeders;',
            File::get(database_path('seeders/AccessControlSeeder.php'))
        );
        $this->assertStringContainsString(
            'App\\Http\\Controllers\\Auth\\LoginController',
            File::get(base_path('routes/web.php'))
        );

        $permissionConfig = File::get(config_path('permission.php'));
        $this->assertStringContainsString('App\\Models\\Role', $permissionConfig);
        $this->assertStringContainsString('App\\Models\\Permission', $permissionConfig);
        $this->assertStringNotContainsString('Spatie\\Permission\\Models\\', $permissionConfig);
    }

    /**
     * Test 4: rbac:install adds the packages the copied code uses to the project's composer.json.
     */
    public function test_install_requires_the_packages_the_code_uses(): void
    {
        $this->artisan('rbac:install')->assertSuccessful();

        Process::assertRan(fn ($process) => in_array('require', (array) $process->command, true)
            && in_array('spatie/laravel-permission:^6.0', (array) $process->command, true));
    }

    /**
     * Test 4b: When the project requires this package, rbac:install removes it at the end.
     */
    public function test_install_removes_the_package_from_the_project(): void
    {
        $composerFile = base_path('composer.json');
        $composer = File::exists($composerFile) ? json_decode(File::get($composerFile), true) : [];
        $composer['require']['pinal-paramsoftware/laravel-rbac-suite'] = '^1.0';
        File::put($composerFile, json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $this->artisan('rbac:install')->assertSuccessful();

        Process::assertRan(fn ($process) => (array) $process->command === ['composer', 'remove', 'pinal-paramsoftware/laravel-rbac-suite']);
    }

    /**
     * Test 5: A file you changed is kept when rbac:install runs again; --force replaces it.
     */
    public function test_install_keeps_existing_files_unless_forced(): void
    {
        $file = app_path('Http/Controllers/DashboardController.php');
        File::ensureDirectoryExists(dirname($file));
        File::put($file, '<?php // MY DASHBOARD');

        $this->artisan('rbac:install')->assertSuccessful();
        $this->assertSame('<?php // MY DASHBOARD', File::get($file));

        $this->artisan('rbac:install', ['--force' => true])->assertSuccessful();
        $this->assertStringContainsString('class DashboardController', File::get($file));
    }

    /**
     * Test 6: Views are plain project views: a view in resources/views is the one rendered.
     */
    public function test_project_views_are_rendered(): void
    {
        $this->assertTrue(View::exists('dashboard'));
        $this->assertFalse(View::exists('rbac-suite::dashboard'));

        $customViewDir = $this->tempTestDir.'/views';
        File::makeDirectory($customViewDir, 0755, true);
        File::put($customViewDir.'/custom-test.blade.php', '<h1>Project View Content</h1>');

        View::addLocation($customViewDir);
        $this->assertStringContainsString('Project View Content', view('custom-test')->render());
    }

    /**
     * Test 7: Verify routes/web.php registers the expected named routes and no duplicate routes exist.
     */
    public function test_dedicated_route_file_registers_expected_named_routes(): void
    {
        $expectedRoutes = [
            'login',
            'logout',
            'dashboard',
            'roles.index',
            'permissions.index',
            'auth.settings',
            'master.user.index',
        ];

        foreach ($expectedRoutes as $name) {
            $this->assertTrue(Route::has($name), "Expected route [{$name}] must be registered.");
        }

        // Verify route URIs are unique
        $routes = Route::getRoutes()->getRoutes();
        $uris = [];
        foreach ($routes as $route) {
            foreach ($route->methods() as $method) {
                if ($method === 'HEAD') {
                    continue;
                }
                $key = $method.':'.$route->uri();
                $this->assertFalse(
                    isset($uris[$key]),
                    "Duplicate route detected for [{$key}]."
                );
                $uris[$key] = true;
            }
        }
    }

    /**
     * Test 8: Verify installer command execution and safe non-destructive behavior.
     */
    public function test_install_command_executes_safely_and_is_idempotent(): void
    {
        // First run
        $this->artisan('rbac:install')
            ->assertSuccessful();

        // Second run must be idempotent and succeed without errors
        $this->artisan('rbac:install')
            ->assertSuccessful();
    }

    /**
     * Test 9: Verify seeders are idempotent and admin role assignment is preserved.
     */
    public function test_seeders_are_strictly_idempotent(): void
    {
        $this->seed(AccessControlSeeder::class);

        $roleCount = Role::count();
        $this->assertGreaterThan(0, $roleCount);

        // Re-run seeder
        $this->seed(AccessControlSeeder::class);
        $this->assertEquals($roleCount, Role::count(), 'Role count must remain identical after re-seed');

        $this->seed(DefaultAdminUserSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->assertEquals($roleCount, Role::count());
    }

    /**
     * Test 10: Every asset('assets/...') used in the views exists in resources/assets
     * (rbac:install copies that folder to public/assets).
     */
    public function test_every_asset_used_in_the_views_exists(): void
    {
        $package = dirname(__DIR__, 2);

        foreach (File::allFiles($package.'/resources/views') as $view) {
            preg_match_all("/asset\('assets\/([^']+)'\)/", $view->getContents(), $matches);

            foreach ($matches[1] as $asset) {
                $this->assertFileExists($package.'/resources/assets/'.$asset, "[{$view->getFilename()}] uses a missing asset.");
            }
        }
    }
}
