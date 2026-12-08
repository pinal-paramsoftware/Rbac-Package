<?php

namespace Parth\LaravelRbacSuite\Database\Seeders;

use Illuminate\Database\Seeder;
use Parth\LaravelRbacSuite\Models\PasswordRule;

class DefaultPasswordRulesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $rules = [
            [
                'rule_code' => PasswordRule::RULE_MIN_LENGTH,
                'rule_name' => 'Minimum Length',
                'rule_value' => 8,
                'is_enabled' => 0,
                'is_active' => 1,
            ],
            [
                'rule_code' => PasswordRule::RULE_UPPERCASE,
                'rule_name' => 'Uppercase Letters',
                'rule_value' => 1,
                'is_enabled' => 0,
                'is_active' => 1,
            ],
            [
                'rule_code' => PasswordRule::RULE_LOWERCASE,
                'rule_name' => 'Lowercase Letters',
                'rule_value' => 1,
                'is_enabled' => 0,
                'is_active' => 1,
            ],
            [
                'rule_code' => PasswordRule::RULE_NUMBER,
                'rule_name' => 'Numbers',
                'rule_value' => 1,
                'is_enabled' => 0,
                'is_active' => 1,
            ],
            [
                'rule_code' => PasswordRule::RULE_SPECIAL_CHAR,
                'rule_name' => 'Special Characters',
                'rule_value' => 1,
                'is_enabled' => 0,
                'is_active' => 1,
            ],
        ];

        foreach ($rules as $rule) {
            PasswordRule::firstOrCreate(
                ['rule_code' => $rule['rule_code']],
                $rule
            );
        }

        PasswordRule::clearCache();
    }
}
