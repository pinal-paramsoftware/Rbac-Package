<?php

namespace Parth\LaravelRbacSuite\Database\Seeders;

use Illuminate\Database\Seeder;
use Parth\LaravelRbacSuite\Models\AuthSetting;

class DefaultAuthSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaultSettings = AuthSetting::defaultSettings();

        foreach ($defaultSettings as $setting) {
            $payload = array_merge($setting, [
                'is_active' => 1,
            ]);

            AuthSetting::firstOrCreate(
                ['auth_code' => $setting['auth_code']],
                $payload
            );
        }
    }
}
