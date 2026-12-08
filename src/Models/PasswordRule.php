<?php

namespace Parth\LaravelRbacSuite\Models;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Parth\LaravelRbacSuite\Rules\ConfiguredPasswordRule;

class PasswordRule extends Model
{
    public const RULE_MIN_LENGTH = 'MIN_LENGTH';

    public const RULE_UPPERCASE = 'UPPERCASE';

    public const RULE_LOWERCASE = 'LOWERCASE';

    public const RULE_NUMBER = 'NUMBER';

    public const RULE_SPECIAL_CHAR = 'SPECIAL_CHAR';

    protected $fillable = [
        'rule_code',
        'rule_name',
        'rule_value',
        'is_enabled',
        'is_active',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'is_active' => 'boolean',
        'rule_value' => 'integer',
    ];

    public function getTable(): string
    {
        return config('rbac-suite.tables.password_rules', 'password_rules');
    }

    protected static function booted(): void
    {
        static::saved(function () {
            static::clearCache();
        });

        static::deleted(function () {
            static::clearCache();
        });
    }

    /**
     * Clear cached active password rules.
     */
    public static function clearCache(): void
    {
        Cache::forget('active_password_rules');
    }

    /**
     * Default password rules that must exist in the table.
     *
     * @return array<int, array<string, int|string|bool>>
     */
    public static function defaultRules(): array
    {
        return [
            [
                'rule_code' => self::RULE_MIN_LENGTH,
                'rule_name' => 'Minimum Length',
                'rule_value' => 8,
                'is_enabled' => false,
                'is_active' => true,
            ],
            [
                'rule_code' => self::RULE_UPPERCASE,
                'rule_name' => 'Uppercase Letters',
                'rule_value' => 1,
                'is_enabled' => false,
                'is_active' => true,
            ],
            [
                'rule_code' => self::RULE_LOWERCASE,
                'rule_name' => 'Lowercase Letters',
                'rule_value' => 1,
                'is_enabled' => false,
                'is_active' => true,
            ],
            [
                'rule_code' => self::RULE_NUMBER,
                'rule_name' => 'Numbers',
                'rule_value' => 1,
                'is_enabled' => false,
                'is_active' => true,
            ],
            [
                'rule_code' => self::RULE_SPECIAL_CHAR,
                'rule_name' => 'Special Characters',
                'rule_value' => 1,
                'is_enabled' => false,
                'is_active' => true,
            ],
        ];
    }

    /**
     * Ensure all default rules exist in the table.
     */
    public static function ensureDefaultRules(): void
    {

        foreach (self::defaultRules() as $rule) {
            self::firstOrCreate(
                ['rule_code' => $rule['rule_code']],
                $rule
            );
        }
    }

    /**
     * Get all active and enabled password rules keyed by rule_code.
     *
     * @return Collection<string, self>
     */
    public static function getActiveRules()
    {
        return Cache::rememberForever('active_password_rules', function () {
            self::ensureDefaultRules();

            return self::where('is_active', 1)
                ->where('is_enabled', 1)
                ->get()
                ->keyBy('rule_code');
        });
    }

    /**
     * Centralized validation rules for passwords across the application.
     *
     * @param  bool  $confirmed  Whether to require password_confirmation field
     * @return array<int, string|ValidationRule>
     */
    public static function getValidationRules(bool $confirmed = true): array
    {
        $rules = [
            'required',
            'string',
            new ConfiguredPasswordRule,
        ];

        if ($confirmed) {
            $rules[] = 'confirmed';
        }

        return $rules;
    }
}
