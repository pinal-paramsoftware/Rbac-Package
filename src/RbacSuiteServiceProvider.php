<?php

namespace Parth\LaravelRbacSuite;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Parth\LaravelRbacSuite\Console\Commands\InstallCommand;
use Parth\LaravelRbacSuite\Models\Permission;
use Parth\LaravelRbacSuite\Models\Role;
use Parth\LaravelRbacSuite\Support\RbacControllerResolver;
use Parth\LaravelRbacSuite\Support\RbacModelResolver;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Spatie\Permission\Models\Role as SpatieRole;
use Spatie\Permission\PermissionRegistrar;

class RbacSuiteServiceProvider extends ServiceProvider
{
    /**
     * Register any package services.
     */
    public function register(): void
    {
        if (file_exists(__DIR__.'/helpers.php')) {
            require_once __DIR__.'/helpers.php';
        }

        $this->mergeConfigFrom(
            __DIR__.'/../config/rbac-suite.php',
            'rbac-suite'
        );

        $this->mergeConfigFrom(
            __DIR__.'/../config/auth-pipeline.php',
            'auth-pipeline'
        );

        $this->app->singleton('rbac-suite', function () {
            return new RbacSuite;
        });

        $this->app->alias('rbac-suite', RbacSuite::class);

        $this->registerControllerBindings();
        $this->registerModelBindings();
    }

    /**
     * Bootstrap any package services.
     */
    public function boot(): void
    {
        $this->registerPublishing();
        $this->registerResources();
        $this->registerMiddleware();
        $this->registerCommands();
        $this->registerBladeDirectives();
        $this->syncSpatieModels();
    }

    /**
     * Bind application-owned controller overrides into the service container.
     */
    protected function registerControllerBindings(): void
    {
        foreach (RbacControllerResolver::getActiveMap() as $packageClass => $activeClass) {
            if ($activeClass !== $packageClass) {
                $this->app->bind($packageClass, $activeClass);
            }
        }
    }

    /**
     * Bind application-owned model overrides into the service container.
     */
    protected function registerModelBindings(): void
    {
        foreach (RbacModelResolver::getActiveMap() as $packageClass => $activeClass) {
            if ($activeClass !== $packageClass) {
                $this->app->bind($packageClass, $activeClass);
            }
        }

    }

    /**
     * Let Spatie use the active Role/Permission models (app/Models copies after rbac:install),
     * unless the project already chose its own in config/permission.php.
     */
    protected function syncSpatieModels(): void
    {
        $registrar = $this->app->make(PermissionRegistrar::class);

        if (in_array(config('permission.models.role'), [null, SpatieRole::class, Role::class], true)) {
            $registrar->setRoleClass(RbacModelResolver::resolve('role'));
        }

        if (in_array(config('permission.models.permission'), [null, SpatiePermission::class, Permission::class], true)) {
            $registrar->setPermissionClass(RbacModelResolver::resolve('permission'));
        }
    }

    /**
     * Register package and Spatie middleware aliases.
     */
    protected function registerMiddleware(): void
    {
        $router = $this->app['router'];

        if (class_exists(RoleMiddleware::class)) {
            $router->aliasMiddleware('role', RoleMiddleware::class);
        }

        if (class_exists(PermissionMiddleware::class)) {
            $router->aliasMiddleware('permission', PermissionMiddleware::class);
        }

        if (class_exists(RoleOrPermissionMiddleware::class)) {
            $router->aliasMiddleware('role_or_permission', RoleOrPermissionMiddleware::class);
        }
    }

    /**
     * Register package Blade directives.
     */
    protected function registerBladeDirectives(): void
    {
        Blade::directive('rbacAsset', function ($expression) {
            return "<?php echo \\Parth\\LaravelRbacSuite\\Support\\RbacAsset::url({$expression}); ?>";
        });
    }

    /**
     * Register package publishing: one tag "rbac-suite" publishes everything.
     * Used by: php artisan rbac:install
     */
    protected function registerPublishing(): void
    {
        $this->publishes([
            __DIR__.'/../config/rbac-suite.php' => config_path('rbac-suite.php'),
            __DIR__.'/../config/auth-pipeline.php' => config_path('auth-pipeline.php'),
            __DIR__.'/../routes/web.php' => base_path('routes/web.php'),
            __DIR__.'/../resources/views' => resource_path('views'),
            __DIR__.'/../resources/assets' => public_path('vendor/rbac-suite'),
            __DIR__.'/../database/migrations' => database_path('migrations'),
            __DIR__.'/../stubs/seeders' => database_path('seeders'),
        ], 'rbac-suite');
    }

    /**
     * Register package resources (views, migrations).
     */
    protected function registerResources(): void
    {
        // Load Namespaced Views (published vendor views take precedence automatically)
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'rbac-suite');

        // Prepend direct host view directory to rbac-suite namespace so host direct views
        // take priority even when references specify the rbac-suite:: namespace
        $this->callAfterResolving('view', function ($view) {
            if (function_exists('resource_path') && is_dir(resource_path('views'))) {
                $view->prependNamespace('rbac-suite', resource_path('views'));
            }
        });

        // Automatically load package migrations if running in console, enabled,
        // and migrations have not already been published to database/migrations
        if ($this->app->runningInConsole() && config('rbac-suite.load_migrations', true)) {
            $publishedMigration = database_path('migrations/2026_01_01_000001_create_rbac_permissions_tables.php');
            if (! file_exists($publishedMigration)) {
                $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
            }
        }
    }

    /**
     * Register Artisan commands if running in console.
     */
    protected function registerCommands(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            InstallCommand::class,
        ]);
    }
}
