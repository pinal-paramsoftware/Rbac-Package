<?php

namespace Parth\LaravelRbacSuite\Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database (php artisan db:seed, migrate:fresh --seed).
     */
    public function run(): void
    {
        $this->call(AccessControlSeeder::class);
    }
}
