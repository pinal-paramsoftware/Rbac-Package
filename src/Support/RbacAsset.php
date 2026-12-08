<?php

namespace Parth\LaravelRbacSuite\Support;

class RbacAsset
{
    /**
     * URL of a package asset, e.g. url('css/app.css') => /vendor/rbac-suite/css/app.css.
     *
     * rbac:install publishes resources/assets to public/vendor/rbac-suite, which is the
     * default prefix. To serve the assets from somewhere else, set RBAC_ASSETS_PREFIX.
     * No file_exists() checks: this runs for every asset on every page.
     */
    public static function url(string $path): string
    {
        $prefix = config('rbac-suite.assets_prefix', 'vendor/rbac-suite');

        return asset(trim($prefix, '/').'/'.ltrim($path, '/'));
    }
}
