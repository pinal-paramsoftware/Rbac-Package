<?php

namespace Parth\LaravelRbacSuite;

use Illuminate\Support\ServiceProvider;
use Parth\LaravelRbacSuite\Console\Commands\InstallCommand;

/**
 * The package only gives you `php artisan rbac:install`.
 *
 * rbac:install copies every controller, model, view, route, config, migration and seeder
 * into your project with your own namespaces (App\..., Database\Seeders). After that your
 * project runs without this package, so it can be removed (like Laravel Breeze).
 */
class RbacSuiteServiceProvider extends ServiceProvider
{
    /**
     * Register the install command.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
            ]);
        }
    }
}
