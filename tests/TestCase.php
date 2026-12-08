<?php

namespace Parth\LaravelRbacSuite\Tests;

use Composer\Autoload\ClassLoader;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Parth\LaravelRbacSuite\Models\Permission;
use Parth\LaravelRbacSuite\Models\Role;
use Parth\LaravelRbacSuite\RbacSuiteServiceProvider;
use Parth\LaravelRbacSuite\Tests\Fixtures\User;
use PragmaRX\Google2FALaravel\ServiceProvider as Google2FAServiceProvider;
use Spatie\Permission\PermissionServiceProvider;
use Yajra\DataTables\DataTablesServiceProvider;

if (! class_exists(RbacSuiteServiceProvider::class)) {
    $loader = new ClassLoader;
    $loader->addPsr4('Parth\\LaravelRbacSuite\\', dirname(__DIR__).'/src/');
    $loader->addPsr4('Parth\\LaravelRbacSuite\\Database\\Seeders\\', dirname(__DIR__).'/database/seeders/');
    $loader->addPsr4('Parth\\LaravelRbacSuite\\Tests\\', __DIR__.'/');
    $loader->register();
} else {
    $loader = new ClassLoader;
    $loader->addPsr4('Parth\\LaravelRbacSuite\\Database\\Seeders\\', dirname(__DIR__).'/database/seeders/');
    $loader->register();
}

if (file_exists(__DIR__.'/fixtures/User.php')) {
    require_once __DIR__.'/fixtures/User.php';
} elseif (file_exists(__DIR__.'/Fixtures/User.php')) {
    require_once __DIR__.'/Fixtures/User.php';
}

if (! class_exists('App\Models\User') && class_exists(User::class)) {
    class_alias(User::class, 'App\Models\User');
}

if (class_exists(\Tests\TestCase::class)) {
    class_alias(\Tests\TestCase::class, 'Parth\LaravelRbacSuite\Tests\PackageBaseTestCase');
} elseif (class_exists(\Orchestra\Testbench\TestCase::class)) {
    class_alias(\Orchestra\Testbench\TestCase::class, 'Parth\LaravelRbacSuite\Tests\PackageBaseTestCase');
} else {
    class_alias(\Illuminate\Foundation\Testing\TestCase::class, 'Parth\LaravelRbacSuite\Tests\PackageBaseTestCase');
}

abstract class TestCase extends PackageBaseTestCase
{
    /** This test's own copy of the Testbench skeleton app (null outside Testbench). */
    private static ?string $appCopy = null;

    /**
     * Testbench boots every test from one shared skeleton app inside vendor/. rbac:install
     * and vendor:publish write models, config, views and migrations into it, and the next
     * test would load them. Each test gets a fresh copy instead.
     */
    public static function applicationBasePath()
    {
        return self::$appCopy ?? parent::applicationBasePath();
    }

    protected function setUp(): void
    {
        if (function_exists('Orchestra\Testbench\default_skeleton_path') && is_subclass_of($this, \Orchestra\Testbench\TestCase::class)) {
            self::$appCopy = sys_get_temp_dir().'/rbac-suite-tests/'.uniqid('app', true);
            (new \Illuminate\Filesystem\Filesystem)->copyDirectory(\Orchestra\Testbench\default_skeleton_path(), self::$appCopy);
        }

        parent::setUp();

        if (isset($this->app) && ! $this->app->providerIsLoaded(RbacSuiteServiceProvider::class)) {
            $this->app->register(RbacSuiteServiceProvider::class);
        }

        // rbac:install writes App\... and Database\Seeders\... classes into this test's app copy.
        // A real project autoloads them through its composer.json; do the same here.
        $loader = new ClassLoader;
        $loader->addPsr4('App\\', app_path().'/');
        $loader->addPsr4('Database\\Seeders\\', database_path('seeders').'/');
        $loader->register();

        // rbac:install runs composer require; never run composer from a test.
        Process::fake();

        $this->setUpDatabase();
    }

    /**
     * Set up baseline database schema for standalone Testbench environment.
     */
    protected function setUpDatabase(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function ($table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        $migrationFiles = [
            '2026_01_01_000001_create_rbac_permissions_tables.php',
            '2026_01_01_000002_add_rbac_columns_to_users_table.php',
            '2026_01_01_000003_create_rbac_authentication_settings_table.php',
            '2026_01_01_000004_create_rbac_password_rules_table.php',
            '2026_01_01_000005_create_rbac_auth_provider_settings_table.php',
            '2026_01_01_000006_create_rbac_email_login_otp_table.php',
            '2026_01_01_000007_create_rbac_user_two_factor_table.php',
            '2026_01_01_000008_create_rbac_user_devices_table.php',
        ];

        foreach ($migrationFiles as $file) {
            $path = dirname(__DIR__).'/database/migrations/'.$file;
            if (file_exists($path)) {
                $migration = require $path;
                $migration->up();
            }
        }
    }

    /**
     * Define package service providers for Orchestra Testbench.
     */
    protected function getPackageProviders($app): array
    {
        $providers = [
            RbacSuiteServiceProvider::class,
        ];

        if (class_exists(PermissionServiceProvider::class)) {
            $providers[] = PermissionServiceProvider::class;
        }

        if (class_exists(Google2FAServiceProvider::class)) {
            $providers[] = Google2FAServiceProvider::class;
        }

        if (class_exists(DataTablesServiceProvider::class)) {
            $providers[] = DataTablesServiceProvider::class;
        }

        return $providers;
    }

    /**
     * Define environment setup for Orchestra Testbench.
     */
    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('app.key', 'base64:yk3+7Wbda58stg1z77m1m7/u59/G6214G03/Z4/V+1U=');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $app['config']->set('auth.defaults.guard', 'web');
        $app['config']->set('auth.guards.web', [
            'driver' => 'session',
            'provider' => 'users',
        ]);
        $app['config']->set('auth.providers.users', [
            'driver' => 'eloquent',
            'model' => 'App\\Models\\User',
        ]);
        $app['config']->set('auth.passwords.users', [
            'provider' => 'users',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ]);

        // The package code runs here as it is (Parth\LaravelRbacSuite\...): load what rbac:install
        // would copy into a project, the config files, the views and the Spatie models.
        $app['config']->set('rbac-suite', require dirname(__DIR__).'/config/rbac-suite.php');
        $app['config']->set('auth-pipeline', require dirname(__DIR__).'/config/auth-pipeline.php');
        $app['config']->set('rbac-suite.user_model', 'App\\Models\\User');
        $app['config']->push('view.paths', dirname(__DIR__).'/resources/views');
        $app['config']->set('permission.models', [
            'role' => Role::class,
            'permission' => Permission::class,
        ]);
    }

    /**
     * rbac:install publishes routes/web.php into the host app; load the same file here.
     */
    protected function defineWebRoutes($router): void
    {
        require dirname(__DIR__).'/routes/web.php';
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        if (self::$appCopy) {
            (new \Illuminate\Filesystem\Filesystem)->deleteDirectory(self::$appCopy);
            self::$appCopy = null;
        }
    }
}
