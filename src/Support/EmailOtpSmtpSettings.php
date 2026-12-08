<?php

namespace Parth\LaravelRbacSuite\Support;

use Illuminate\Database\Eloquent\Model;
use Parth\LaravelRbacSuite\Models\AuthProviderSetting;

class EmailOtpSmtpSettings
{
    /** Name of the mailer built from the SMTP settings saved on the settings page. */
    public const MAILER = 'rbac_smtp';

    /**
     * @return array{
     *   host: string,
     *   port: int,
     *   username: string,
     *   password: string,
     *   encryption: string,
     *   from_address: string,
     *   from_name: string,
     *   has_password: bool
     * }
     */
    public static function resolve(): array
    {
        $saved = static::saved();
        $password = (string) ($saved?->password ?? '');
        if ($password === '') {
            $password = (string) config('mail.mailers.smtp.password', '');
        }

        // each field: the value saved on the settings page, else the app's mail config
        return [
            'host' => trim((string) ($saved?->host ?: config('mail.mailers.smtp.host', ''))),
            'port' => (int) ($saved?->port ?: config('mail.mailers.smtp.port', 587)),
            'username' => trim((string) ($saved?->username ?: config('mail.mailers.smtp.username', ''))),
            'password' => $password,
            'encryption' => trim((string) ($saved?->encryption ?: config('mail.mailers.smtp.encryption', 'tls'))),
            'from_address' => trim((string) ($saved?->from_address ?: config('mail.from.address', ''))),
            'from_name' => trim((string) ($saved?->from_name ?: config('mail.from.name', ''))),
            'has_password' => $password !== '',
        ];
    }

    /**
     * True when SMTP is saved on the settings page with a host, a port and a from address.
     */
    public static function isConfigured(): bool
    {
        $saved = static::saved();

        return $saved !== null
            && trim((string) $saved->host) !== ''
            && (int) $saved->port > 0
            && trim((string) $saved->from_address) !== '';
    }

    /**
     * The SMTP row saved on the settings page, or null when none is saved
     * (or the table is not migrated yet).
     */
    protected static function saved(): ?Model
    {
        try {
            return RbacModelResolver::resolve('auth_provider_setting')::query()
                ->where('provider_code', AuthProviderSetting::PROVIDER_SMTP)
                ->first();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * The mailer Email OTP and the test email are sent with:
     * - SMTP saved on the settings page: the separate 'rbac_smtp' mailer, built from those settings;
     * - nothing saved: the app's own default mailer (MAIL_MAILER: smtp, ses, mailgun, log, array, ...).
     * The app's mail.default and mail.from are never changed, so other mail is not affected.
     */
    public static function mailer(): string
    {
        if (! static::isConfigured()) {
            return (string) config('mail.default');
        }

        $settings = static::resolve();

        config(['mail.mailers.'.static::MAILER => [
            'transport' => 'smtp',
            // 'smtps' = SSL from the start; 'smtp' = STARTTLS when the server offers it
            'scheme' => strtolower($settings['encryption']) === 'ssl' ? 'smtps' : 'smtp',
            'host' => $settings['host'],
            'port' => $settings['port'],
            'username' => $settings['username'] !== '' ? $settings['username'] : null,
            'password' => $settings['password'] !== '' ? $settings['password'] : null,
            'timeout' => null,
        ]]);

        // the settings may have been saved since this mailer was last built
        app('mail.manager')->purge(static::MAILER);

        return static::MAILER;
    }

    /**
     * The "from" for Email OTP and the test email: the saved SMTP settings when they are
     * used, otherwise the app's mail.from.
     *
     * @return array{address: string, name: string}
     */
    public static function from(): array
    {
        if (! static::isConfigured()) {
            return [
                'address' => trim((string) config('mail.from.address', '')),
                'name' => trim((string) config('mail.from.name', '')),
            ];
        }

        $settings = static::resolve();

        return ['address' => $settings['from_address'], 'name' => $settings['from_name']];
    }
}
