<?php

namespace Parth\LaravelRbacSuite\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Parth\LaravelRbacSuite\Models\AuthProviderSetting;
use Parth\LaravelRbacSuite\Models\AuthSetting;
use Parth\LaravelRbacSuite\Models\PasswordRule;
use Parth\LaravelRbacSuite\Models\UserDevice;
use Parth\LaravelRbacSuite\Models\UserTwoFactor;
use Parth\LaravelRbacSuite\Services\DeviceAuthorizationService;
use Parth\LaravelRbacSuite\Support\CaptchaConfiguration;
use Parth\LaravelRbacSuite\Support\CaptchaSettings;
use Parth\LaravelRbacSuite\Support\EmailOtpMailConfiguration;
use Parth\LaravelRbacSuite\Support\EmailOtpSmtpSettings;
use Parth\LaravelRbacSuite\Support\MobileOtpSmsConfiguration;
use Parth\LaravelRbacSuite\Support\MobileOtpSmsSettings;
use Parth\LaravelRbacSuite\Support\WhatsAppGatewaySettings;
use Parth\LaravelRbacSuite\Support\WhatsAppOtpConfiguration;
use PragmaRX\Google2FA\Google2FA;
use Parth\LaravelRbacSuite\Facades\RbacSuite;

class AuthSettingController extends BaseController
{
    public function __construct(
        protected DeviceAuthorizationService $deviceAuthorizationService
    ) {}

    public function index(Request $request)
    {
        $title = 'Auth-Settings';

        return rbac_view('master.AuthSettings.setting', compact('title'));
    }

    /* =========================
       GET AUTH SETTINGS
    ==========================*/
    public function getAuthenticationSettings(Request $request)
    {
        AuthSetting::ensureDefaultSettings();

        $settings = AuthSetting::where('is_active', 1)->get();

        return response()->json(
            $settings->map(function ($s) {
                return [
                    'authSettingId' => $s->id,
                    'authCode' => $s->auth_code,
                    'isEnabled' => (bool) $s->is_enabled,
                    'otpattempt' => $s->otp_attempt,
                    'otpresetTime' => $s->otp_reset_time,
                    'otpexpiryTime' => $s->otp_expiry_time,
                ];
            })
        );
    }

    public function getSmtpSettings(Request $request)
    {
        $settings = EmailOtpSmtpSettings::resolve();
        $emailSetting = AuthSetting::where('auth_code', AuthSetting::CODE_EMAIL_OTP)->first();

        return response()->json([
            'host' => $settings['host'],
            'port' => $settings['port'],
            'username' => $settings['username'],
            'encryption' => $settings['encryption'],
            'from_address' => $settings['from_address'],
            'from_name' => $settings['from_name'],
            'has_password' => $settings['has_password'],
            'authSettingId' => $emailSetting?->id,
            'isEnabled' => (bool) ($emailSetting?->is_enabled ?? false),
            'otpattempt' => $emailSetting?->otp_attempt ?? 5,
            'otpresetTime' => $emailSetting?->otp_reset_time ?? 5,
            'otpexpiryTime' => $emailSetting?->otp_expiry_time ?? 10,
        ]);
    }

    public function updateSmtpSettings(Request $request)
    {
        $normalizedData = [
            'host' => trim((string) ($request->input('host') ?? $request->input('smtp_host') ?? $request->input('smtp_server') ?? '')),
            'port' => $request->input('port') ?? $request->input('smtp_port'),
            'username' => trim((string) ($request->input('username') ?? $request->input('smtp_username') ?? '')),
            'password' => $request->input('password') ?? $request->input('smtp_password'),
            'encryption' => strtolower(trim((string) ($request->input('encryption') ?? $request->input('smtp_encryption') ?? 'tls'))),
            'from_address' => trim((string) ($request->input('from_address') ?? $request->input('from_email') ?? $request->input('email') ?? '')),
            'from_name' => trim((string) ($request->input('from_name') ?? $request->input('smtp_from_name') ?? '')),
            'otpattempt' => $request->input('otpattempt') ?? $request->input('Otpattempt') ?? $request->input('email_otp_attempts'),
            'otpresetTime' => $request->input('otpresetTime') ?? $request->input('OtpresetTime') ?? $request->input('email_otp_reset'),
            'otpexpiryTime' => $request->input('otpexpiryTime') ?? $request->input('OtpexpiryTime') ?? $request->input('email_otp_expiry'),
        ];

        if ($normalizedData['encryption'] === '') {
            $normalizedData['encryption'] = 'none';
        }

        $validator = validator($normalizedData, [
            'host' => 'required|string|max:255',
            'port' => 'required|integer|min:1|max:65535',
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string|max:2048',
            'encryption' => 'required|string|in:tls,ssl,none',
            'from_address' => 'required|email|max:255',
            'from_name' => 'nullable|string|max:255',
            'otpattempt' => 'nullable|integer|min:1|max:10',
            'otpresetTime' => 'nullable|integer|min:1|max:60',
            'otpexpiryTime' => 'nullable|integer|min:1|max:120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'result' => false,
                'message' => 'Validation error: '.implode(', ', Arr::flatten($validator->errors()->toArray())),
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        DB::beginTransaction();
        try {
            $providerSettings = AuthProviderSetting::query()
                ->firstOrNew(['provider_code' => AuthProviderSetting::PROVIDER_SMTP]);

            $existingPassword = (string) ($providerSettings->password ?? '');
            $submittedPassword = (string) ($data['password'] ?? '');

            $resolvedPassword = trim($submittedPassword) !== ''
                ? $submittedPassword
                : $existingPassword;

            $providerSettings->fill([
                'host' => $data['host'],
                'port' => (int) $data['port'],
                'encryption' => $data['encryption'],
                'from_address' => $data['from_address'],
                'from_name' => $data['from_name'] !== '' ? $data['from_name'] : null,
                'username' => $data['username'] !== '' ? $data['username'] : null,
                'password' => $resolvedPassword !== '' ? $resolvedPassword : null,
            ]);
            $providerSettings->save();

            $emailSetting = AuthSetting::where('auth_code', AuthSetting::CODE_EMAIL_OTP)->first();
            if ($emailSetting) {
                $dirtyEmail = false;
                if (isset($data['otpattempt']) && $data['otpattempt'] !== null) {
                    $emailSetting->otp_attempt = (int) $data['otpattempt'];
                    $dirtyEmail = true;
                }
                if (isset($data['otpresetTime']) && $data['otpresetTime'] !== null) {
                    $emailSetting->otp_reset_time = (int) $data['otpresetTime'];
                    $dirtyEmail = true;
                }
                if (isset($data['otpexpiryTime']) && $data['otpexpiryTime'] !== null) {
                    $emailSetting->otp_expiry_time = (int) $data['otpexpiryTime'];
                    $dirtyEmail = true;
                }
                if ($dirtyEmail) {
                    $emailSetting->save();
                }
            }

            DB::commit();

            return response()->json([
                'result' => true,
                'message' => 'SMTP settings saved successfully.',
            ]);
        } catch (\Throwable $exception) {
            DB::rollBack();
            Log::error('Error saving SMTP settings', [
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'result' => false,
                'message' => 'Unable to save SMTP settings. Please try again.',
            ], 500);
        }
    }

    public function sendTestEmail(Request $request)
    {
        $recipientEmail = trim((string) ($request->input('recipient_email') ?? $request->input('email') ?? ''));

        $validator = validator(
            ['recipient_email' => $recipientEmail],
            ['recipient_email' => 'required|email|max:255']
        );

        if ($validator->fails()) {
            return response()->json([
                'result' => false,
                'message' => 'Validation error: '.implode(', ', Arr::flatten($validator->errors()->toArray())),
                'errors' => $validator->errors(),
            ], 422);
        }

        if (! EmailOtpSmtpSettings::isConfigured()) {
            return response()->json([
                'result' => false,
                'message' => 'SMTP configuration is incomplete or not saved yet. Please configure and save SMTP settings first.',
            ], 422);
        }

        $savedSettings = EmailOtpSmtpSettings::resolve();

        $submittedHost = $request->input('host') ?? $request->input('smtp_host');
        $submittedPort = $request->input('port') ?? $request->input('smtp_port');
        $submittedFromAddress = $request->input('from_address') ?? $request->input('from_email');
        $submittedUsername = $request->input('username') ?? $request->input('smtp_username');
        $submittedEncryption = $request->input('encryption') ?? $request->input('smtp_encryption');
        $submittedFromName = $request->input('from_name') ?? $request->input('smtp_from_name');
        $submittedPassword = $request->input('password') ?? $request->input('smtp_password');

        if (
            $submittedHost !== null ||
            $submittedPort !== null ||
            $submittedFromAddress !== null ||
            $submittedUsername !== null ||
            $submittedEncryption !== null ||
            $submittedFromName !== null ||
            ! empty($submittedPassword)
        ) {
            $hasChanges = false;
            if ($submittedHost !== null && trim((string) $submittedHost) !== (string) $savedSettings['host']) {
                $hasChanges = true;
            }
            if ($submittedPort !== null && (int) $submittedPort !== (int) $savedSettings['port']) {
                $hasChanges = true;
            }
            if ($submittedFromAddress !== null && trim((string) $submittedFromAddress) !== (string) $savedSettings['from_address']) {
                $hasChanges = true;
            }
            if ($submittedUsername !== null && trim((string) $submittedUsername) !== (string) $savedSettings['username']) {
                $hasChanges = true;
            }
            if ($submittedEncryption !== null && strtolower(trim((string) $submittedEncryption)) !== strtolower((string) ($savedSettings['encryption'] ?? 'tls'))) {
                $hasChanges = true;
            }
            if ($submittedFromName !== null && trim((string) $submittedFromName) !== (string) ($savedSettings['from_name'] ?? '')) {
                $hasChanges = true;
            }
            if (! empty($submittedPassword)) {
                $hasChanges = true;
            }

            if ($hasChanges) {
                return response()->json([
                    'result' => false,
                    'message' => 'You have unsaved SMTP configuration changes. Please save the settings before sending a test email.',
                ], 422);
            }
        }

        try {
            $from = EmailOtpSmtpSettings::from();

            Mail::mailer(EmailOtpSmtpSettings::mailer())->send(rbac_view_name('emails.smtp-test'), [], function ($message) use ($recipientEmail, $from): void {
                $message->from($from['address'], $from['name'] !== '' ? $from['name'] : null)
                    ->to($recipientEmail)
                    ->subject('SMTP Configuration Test Email');
            });

            return response()->json([
                'result' => true,
                'message' => 'Test email sent successfully to the specified email address.',
            ]);
        } catch (\Throwable $exception) {
            Log::error('SMTP test email sending failed', [
                'error' => $exception->getMessage(),
            ]);

            $userMessage = 'Failed to send test email due to mail server error. Please verify your SMTP settings and connection.';
            $msg = $exception->getMessage();
            if (stripos($msg, 'authenticate') !== false || stripos($msg, 'auth') !== false || stripos($msg, 'password') !== false || stripos($msg, 'credential') !== false) {
                $userMessage = 'Failed to send test email: SMTP authentication failed. Please check your username and password.';
            } elseif (stripos($msg, 'connect') !== false || stripos($msg, 'refused') !== false || stripos($msg, 'timed out') !== false || stripos($msg, 'timeout') !== false) {
                $userMessage = 'Failed to send test email: Unable to connect to the SMTP server. Please verify the host and port.';
            }

            return response()->json([
                'result' => false,
                'message' => $userMessage,
            ], 500);
        }
    }

    public function getWhatsAppGatewaySettings(Request $request)
    {
        $settings = WhatsAppGatewaySettings::resolve();
        $whatsAppSetting = AuthSetting::where('auth_code', AuthSetting::CODE_WHATSAPP_OTP)->first();

        return response()->json([
            'url' => $settings['url'],
            'username' => $settings['username'],
            'sender_id' => $settings['sender_id'],
            'template' => $settings['template'],
            'timeout' => $settings['timeout'],
            'verify_ssl' => $settings['verify_ssl'],
            'has_token' => $settings['has_token'],
            'has_password' => $settings['has_password'],
            'authSettingId' => $whatsAppSetting?->id,
            'isEnabled' => (bool) ($whatsAppSetting?->is_enabled ?? false),
            'otpattempt' => $whatsAppSetting?->otp_attempt ?? 5,
            'otpresetTime' => $whatsAppSetting?->otp_reset_time ?? 5,
            'otpexpiryTime' => $whatsAppSetting?->otp_expiry_time ?? 10,
        ]);
    }

    public function updateWhatsAppGatewaySettings(Request $request)
    {
        $normalizedInput = array_merge($request->all(), [
            'otpattempt' => $request->input('otpattempt') ?? $request->input('Otpattempt') ?? $request->input('whatsapp_otp_attempts'),
            'otpresetTime' => $request->input('otpresetTime') ?? $request->input('OtpresetTime') ?? $request->input('whatsapp_otp_reset'),
            'otpexpiryTime' => $request->input('otpexpiryTime') ?? $request->input('OtpexpiryTime') ?? $request->input('whatsapp_otp_expiry'),
        ]);

        $data = validator($normalizedInput, [
            'url' => 'required|url|max:2048',
            'token' => 'nullable|string|max:2048',
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string|max:2048',
            'sender_id' => 'required|string|max:255',
            'template' => 'required|string|max:255',
            'timeout' => 'required|integer|min:1|max:120',
            'verify_ssl' => 'required|boolean',
            'otpattempt' => 'nullable|integer|min:1|max:10',
            'otpresetTime' => 'nullable|integer|min:1|max:60',
            'otpexpiryTime' => 'nullable|integer|min:1|max:120',
        ])->validate();

        $providerSettings = AuthProviderSetting::query()
            ->firstOrNew(['provider_code' => AuthProviderSetting::PROVIDER_WHATSAPP]);

        $existingToken = (string) ($providerSettings->token ?? '');
        $existingPassword = (string) ($providerSettings->password ?? '');

        if ($existingToken === '') {
            $existingToken = trim((string) config('services.whatsapp_gateway.token'));
        }
        if ($existingPassword === '') {
            $existingPassword = (string) config('services.whatsapp_gateway.password');
        }

        $resolvedToken = trim((string) ($data['token'] ?? '')) !== ''
            ? trim((string) $data['token'])
            : $existingToken;

        $resolvedUsername = trim((string) ($data['username'] ?? ''));
        if ($resolvedUsername === '' && $providerSettings->username) {
            $resolvedUsername = (string) $providerSettings->username;
        }

        $resolvedPassword = trim((string) ($data['password'] ?? '')) !== ''
            ? (string) $data['password']
            : $existingPassword;

        if ($resolvedToken === '' && ($resolvedUsername === '' || $resolvedPassword === '')) {
            return response()->json([
                'result' => false,
                'message' => 'Provide either WhatsApp token or username/password.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $providerSettings->fill([
                'url' => trim((string) $data['url']),
                'token' => $resolvedToken,
                'username' => $resolvedUsername !== '' ? $resolvedUsername : null,
                'password' => $resolvedPassword !== '' ? $resolvedPassword : null,
                'sender_id' => trim((string) $data['sender_id']),
                'template' => trim((string) $data['template']),
                'timeout' => (int) $data['timeout'],
                'verify_ssl' => (bool) $data['verify_ssl'],
            ]);
            $providerSettings->save();

            $whatsAppSetting = AuthSetting::where('auth_code', AuthSetting::CODE_WHATSAPP_OTP)->first();
            if ($whatsAppSetting) {
                $dirtyWhatsApp = false;
                if (isset($data['otpattempt']) && $data['otpattempt'] !== null) {
                    $whatsAppSetting->otp_attempt = (int) $data['otpattempt'];
                    $dirtyWhatsApp = true;
                }
                if (isset($data['otpresetTime']) && $data['otpresetTime'] !== null) {
                    $whatsAppSetting->otp_reset_time = (int) $data['otpresetTime'];
                    $dirtyWhatsApp = true;
                }
                if (isset($data['otpexpiryTime']) && $data['otpexpiryTime'] !== null) {
                    $whatsAppSetting->otp_expiry_time = (int) $data['otpexpiryTime'];
                    $dirtyWhatsApp = true;
                }
                if ($dirtyWhatsApp) {
                    $whatsAppSetting->save();
                }
            }

            DB::commit();

            WhatsAppGatewaySettings::apply();

            return response()->json([
                'result' => true,
                'message' => 'WhatsApp gateway settings saved successfully.',
            ]);
        } catch (\Throwable $exception) {
            DB::rollBack();
            Log::error('Unable to save WhatsApp gateway settings', [
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'result' => false,
                'message' => 'Unable to save WhatsApp gateway settings.',
            ], 500);
        }
    }

    public function getMobileOtpGatewaySettings(Request $request)
    {
        $settings = MobileOtpSmsSettings::resolve();
        $mobileSetting = AuthSetting::where('auth_code', AuthSetting::CODE_MOBILE_OTP)->first();

        return response()->json([
            'url' => $settings['url'],
            'username' => $settings['username'],
            'sender_id' => $settings['sender_id'],
            'template' => $settings['template'],
            'timeout' => $settings['timeout'],
            'verify_ssl' => $settings['verify_ssl'],
            'has_token' => $settings['has_token'],
            'has_password' => $settings['has_password'],
            'authSettingId' => $mobileSetting?->id,
            'isEnabled' => (bool) ($mobileSetting?->is_enabled ?? false),
            'otpattempt' => $mobileSetting?->otp_attempt ?? 5,
            'otpresetTime' => $mobileSetting?->otp_reset_time ?? 5,
            'otpexpiryTime' => $mobileSetting?->otp_expiry_time ?? 10,
        ]);
    }

    public function updateMobileOtpGatewaySettings(Request $request)
    {
        $normalizedInput = array_merge($request->all(), [
            'otpattempt' => $request->input('otpattempt') ?? $request->input('Otpattempt') ?? $request->input('mobile_otp_attempts'),
            'otpresetTime' => $request->input('otpresetTime') ?? $request->input('OtpresetTime') ?? $request->input('mobile_otp_reset'),
            'otpexpiryTime' => $request->input('otpexpiryTime') ?? $request->input('OtpexpiryTime') ?? $request->input('mobile_otp_expiry'),
        ]);

        $data = validator($normalizedInput, [
            'url' => 'required|url|max:2048',
            'token' => 'nullable|string|max:2048',
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string|max:2048',
            'sender_id' => 'nullable|string|max:255',
            'template' => 'nullable|string|max:255',
            'timeout' => 'required|integer|min:1|max:120',
            'verify_ssl' => 'required|boolean',
            'otpattempt' => 'nullable|integer|min:1|max:10',
            'otpresetTime' => 'nullable|integer|min:1|max:60',
            'otpexpiryTime' => 'nullable|integer|min:1|max:120',
        ])->validate();

        $providerSettings = AuthProviderSetting::query()
            ->firstOrNew(['provider_code' => AuthProviderSetting::PROVIDER_SMS]);

        $existingToken = (string) ($providerSettings->token ?? '');
        $existingPassword = (string) ($providerSettings->password ?? '');

        if ($existingToken === '') {
            $existingToken = trim((string) config('services.sms_gateway.token'));
        }
        if ($existingPassword === '') {
            $existingPassword = (string) config('services.sms_gateway.password');
        }

        $resolvedToken = trim((string) ($data['token'] ?? '')) !== ''
            ? trim((string) $data['token'])
            : $existingToken;

        $resolvedUsername = trim((string) ($data['username'] ?? ''));
        if ($resolvedUsername === '' && $providerSettings->username) {
            $resolvedUsername = (string) $providerSettings->username;
        }

        $resolvedPassword = trim((string) ($data['password'] ?? '')) !== ''
            ? (string) $data['password']
            : $existingPassword;

        if ($resolvedToken === '' && ($resolvedUsername === '' || $resolvedPassword === '')) {
            return response()->json([
                'result' => false,
                'message' => 'Provide either SMS gateway token or username/password credentials.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $providerSettings->fill([
                'url' => trim((string) $data['url']),
                'token' => $resolvedToken,
                'username' => $resolvedUsername !== '' ? $resolvedUsername : null,
                'password' => $resolvedPassword !== '' ? $resolvedPassword : null,
                'sender_id' => trim((string) ($data['sender_id'] ?? '')) !== '' ? trim((string) $data['sender_id']) : null,
                'template' => trim((string) ($data['template'] ?? '')) !== '' ? trim((string) $data['template']) : null,
                'timeout' => (int) $data['timeout'],
                'verify_ssl' => (bool) $data['verify_ssl'],
            ]);
            $providerSettings->save();

            $mobileSetting = AuthSetting::where('auth_code', AuthSetting::CODE_MOBILE_OTP)->first();
            if ($mobileSetting) {
                $dirtyMobile = false;
                if (isset($data['otpattempt']) && $data['otpattempt'] !== null) {
                    $mobileSetting->otp_attempt = (int) $data['otpattempt'];
                    $dirtyMobile = true;
                }
                if (isset($data['otpresetTime']) && $data['otpresetTime'] !== null) {
                    $mobileSetting->otp_reset_time = (int) $data['otpresetTime'];
                    $dirtyMobile = true;
                }
                if (isset($data['otpexpiryTime']) && $data['otpexpiryTime'] !== null) {
                    $mobileSetting->otp_expiry_time = (int) $data['otpexpiryTime'];
                    $dirtyMobile = true;
                }
                if ($dirtyMobile) {
                    $mobileSetting->save();
                }
            }

            DB::commit();

            MobileOtpSmsSettings::apply();

            return response()->json([
                'result' => true,
                'message' => 'Mobile OTP SMS gateway settings saved successfully.',
            ]);
        } catch (\Throwable $exception) {
            DB::rollBack();
            Log::error('Unable to save Mobile OTP SMS gateway settings', [
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'result' => false,
                'message' => 'Unable to save Mobile OTP SMS gateway settings.',
            ], 500);
        }
    }

    public function getCaptchaSettings(Request $request)
    {
        $settings = CaptchaSettings::resolve();

        return response()->json([
            'url' => $settings['url'],
            'site_key' => $settings['site_key'],
            'timeout' => $settings['timeout'],
            'verify_ssl' => $settings['verify_ssl'],
            'has_secret' => $settings['has_secret'],
            'has_token' => $settings['has_secret'],
        ]);
    }

    public function updateCaptchaSettings(Request $request)
    {
        $data = $request->validate([
            'url' => 'nullable|url|max:2048',
            'site_key' => 'nullable|string|max:255',
            'secret' => 'nullable|string|max:2048',
            'token' => 'nullable|string|max:2048',
            'timeout' => 'nullable|integer|min:1|max:120',
            'verify_ssl' => 'nullable|boolean',
        ]);

        $providerSettings = AuthProviderSetting::query()
            ->firstOrNew(['provider_code' => AuthProviderSetting::PROVIDER_CAPTCHA]);

        $existingSecret = (string) ($providerSettings->token ?? $providerSettings->password ?? '');
        if ($existingSecret === '') {
            $existingSecret = (string) config('services.captcha.secret');
        }

        $submittedSecret = trim((string) ($data['secret'] ?? $data['token'] ?? ''));
        $resolvedSecret = $submittedSecret !== '' ? $submittedSecret : $existingSecret;
        $siteKey = trim((string) ($data['site_key'] ?? $providerSettings->username ?? config('services.captcha.site_key') ?? ''));

        DB::beginTransaction();
        try {
            $providerSettings->fill([
                'provider_code' => AuthProviderSetting::PROVIDER_CAPTCHA,
                'url' => trim((string) ($data['url'] ?? $providerSettings->url ?? '')),
                'username' => $siteKey !== '' ? $siteKey : null,
                'sender_id' => $siteKey !== '' ? $siteKey : null,
                'token' => $resolvedSecret !== '' ? $resolvedSecret : null,
                'password' => $resolvedSecret !== '' ? $resolvedSecret : null,
                'timeout' => isset($data['timeout']) ? (int) $data['timeout'] : ($providerSettings->timeout ?? 10),
                'verify_ssl' => isset($data['verify_ssl']) ? (bool) $data['verify_ssl'] : ($providerSettings->verify_ssl ?? true),
            ]);
            $providerSettings->save();

            DB::commit();

            CaptchaSettings::apply();

            return response()->json([
                'result' => true,
                'message' => 'Captcha settings saved successfully.',
            ]);
        } catch (\Throwable $exception) {
            DB::rollBack();
            Log::error('Error saving Captcha settings', [
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'result' => false,
                'message' => 'Unable to save Captcha settings.',
            ], 500);
        }
    }

    public function getTwoFactorSettings(Request $request)
    {
        AuthSetting::ensureDefaultSettings();

        $setting = AuthSetting::query()
            ->where('auth_code', AuthSetting::CODE_TWO_FACTOR)
            ->where('is_active', 1)
            ->first();

        $twoFactorProfile = $this->resolveTwoFactorProfile();
        $secret = (string) ($twoFactorProfile?->secret_key ?? '');

        return response()->json([
            'authSettingId' => $setting?->id,
            'isEnabled' => (bool) ($setting?->is_enabled ?? false),
            'otpattempt' => $setting?->otp_attempt,
            'otpexpiryTime' => $setting?->otp_expiry_time,
            'google2fa_enabled' => (bool) ($twoFactorProfile?->is_enabled ?? false),
            'has_secret' => $secret !== '',
            'has_google2fa_secret' => $secret !== '',
            'totalUsers' => RbacSuite::userModel()::query()->count(),
            'configuredUsers' => UserTwoFactor::query()->where('is_enabled', 1)->count(),
            'activeRows' => UserTwoFactor::query()->where('is_active', 1)->count(),
        ]);
    }

    public function updateTwoFactorSettings(Request $request)
    {
        AuthSetting::ensureDefaultSettings();

        $settingId = $request->input('id') ?? $request->input('authSettingId');
        if (! $settingId) {
            $settingId = AuthSetting::where('auth_code', AuthSetting::CODE_TWO_FACTOR)->value('id');
        }

        $normalized = array_merge($request->all(), [
            'id' => $settingId,
            'Otpattempt' => $request->input('Otpattempt') ?? $request->input('otpattempt'),
            'OtpexpiryTime' => $request->input('OtpexpiryTime') ?? $request->input('otpexpiryTime'),
        ]);

        $data = validator($normalized, [
            'id' => 'required|integer',
            'is_enabled' => 'required|boolean',
            'Otpattempt' => 'nullable|integer|min:1|max:10',
            'OtpexpiryTime' => 'nullable|integer|min:1|max:120',
            'google2fa_enabled' => 'nullable|boolean',
            'google2fa_secret' => 'nullable|string|min:16|max:255',
        ])->validate();

        if ((bool) $data['is_enabled'] && (($data['Otpattempt'] ?? null) === null || ($data['OtpexpiryTime'] ?? null) === null)) {
            return response()->json([
                'result' => false,
                'message' => '2FA attempts and expiry time are required when Two-Factor Authentication is enabled.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $setting = AuthSetting::find($data['id']);
            if (! $setting) {
                $setting = AuthSetting::where('auth_code', AuthSetting::CODE_TWO_FACTOR)->first();
            }

            if ($setting) {
                $setting->fill([
                    'is_enabled' => $data['is_enabled'] ? 1 : 0,
                    'otp_attempt' => $data['Otpattempt'] ?? $setting->otp_attempt,
                    'otp_expiry_time' => $data['OtpexpiryTime'] ?? $setting->otp_expiry_time ?? 10,
                ]);
                $setting->save();
            } else {
                AuthSetting::create([
                    'auth_code' => AuthSetting::CODE_TWO_FACTOR,
                    'auth_name' => 'Two-Factor Authentication',
                    'is_enabled' => $data['is_enabled'] ? 1 : 0,
                    'otp_attempt' => $data['Otpattempt'] ?? 5,
                    'otp_reset_time' => null,
                    'otp_expiry_time' => $data['OtpexpiryTime'] ?? 10,
                    'is_active' => 1,
                ]);
            }

            $this->syncUserTwoFactorRows((bool) $data['is_enabled']);
            $this->saveTwoFactorProfileSettings($data, (bool) $data['is_enabled']);

            DB::commit();

            return response()->json([
                'result' => true,
                'message' => 'Two-factor settings updated successfully.',
            ]);
        } catch (\Throwable $exception) {
            DB::rollBack();
            Log::error('Unable to update two-factor settings', [
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'result' => false,
                'message' => 'Unable to update two-factor settings.',
            ], 500);
        }
    }

    /* =========================
       UPDATE AUTH SETTINGS
    ==========================*/
    public function updateAuthenticationSettings(Request $request)
    {
        AuthSetting::ensureDefaultSettings();

        $validAuthCodes = collect(AuthSetting::defaultSettings())
            ->pluck('auth_code')
            ->all();

        $rawInput = $request->all();
        if (isset($rawInput['settings']) && is_array($rawInput['settings'])) {
            $rawInput = $rawInput['settings'];
        }
        if (Arr::isAssoc($rawInput) && (isset($rawInput['auth_code']) || isset($rawInput['authCode']))) {
            $rawInput = [$rawInput];
        }

        $normalizedInput = [];
        if (is_array($rawInput)) {
            foreach ($rawInput as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $normalizedInput[] = [
                    'id' => $item['id'] ?? $item['authSettingId'] ?? null,
                    'auth_code' => $item['auth_code'] ?? $item['authCode'] ?? null,
                    'is_enabled' => $item['is_enabled'] ?? $item['isEnabled'] ?? null,
                    'Otpattempt' => $item['otp_attempt'] ?? $item['Otpattempt'] ?? $item['otpattempt'] ?? null,
                    'OtpresetTime' => $item['otp_reset_time'] ?? $item['OtpresetTime'] ?? $item['otpresetTime'] ?? null,
                    'OtpexpiryTime' => $item['otp_expiry_time'] ?? $item['OtpexpiryTime'] ?? $item['otpexpiryTime'] ?? null,
                ];
            }
        }

        $validator = validator($normalizedInput, [
            '*.id' => 'nullable|integer',
            '*.auth_code' => 'required|string|in:'.implode(',', $validAuthCodes),
            '*.is_enabled' => 'required|boolean',
            '*.Otpattempt' => 'nullable|integer|min:1|max:10',
            '*.OtpresetTime' => 'nullable|integer|min:1|max:60',
            '*.OtpexpiryTime' => 'nullable|integer|min:1|max:120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'result' => false,
                'message' => 'Validation error: '.implode(', ', Arr::flatten($validator->errors()->toArray())),
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        if (empty($data)) {
            return response()->json([
                'result' => false,
                'message' => 'No authentication settings were provided.',
                'errors' => [
                    'settings' => ['No authentication settings were provided.'],
                ],
            ], 422);
        }

        // Verify that at least one authentication method remains enabled
        $loginMethods = [
            AuthSetting::CODE_CAPTCHA,
            AuthSetting::CODE_EMAIL_OTP,
            AuthSetting::CODE_MOBILE_OTP,
            AuthSetting::CODE_WHATSAPP_OTP,
            AuthSetting::CODE_TWO_FACTOR,
            AuthSetting::CODE_MAC_FUNCTIONALITY,
        ];

        $submittedLoginMethods = collect($data)->whereIn('auth_code', $loginMethods);
        if ($submittedLoginMethods->isNotEmpty()) {
            $anySubmittedLoginEnabled = $submittedLoginMethods->contains(fn ($item) => (bool) $item['is_enabled']);
            if (! $anySubmittedLoginEnabled) {
                $submittedCodes = collect($data)->pluck('auth_code')->all();
                $existingEnabledOther = AuthSetting::query()
                    ->where('is_active', 1)
                    ->where('is_enabled', 1)
                    ->whereIn('auth_code', $loginMethods)
                    ->whereNotIn('auth_code', $submittedCodes)
                    ->exists();

                if (! $existingEnabledOther) {
                    return response()->json([
                        'result' => false,
                        'message' => 'At least one authentication method must be enabled.',
                        'errors' => [
                            'settings' => ['At least one authentication method must be enabled.'],
                        ],
                    ], 422);
                }
            }
        }

        foreach ($data as $item) {
            $authCode = $item['auth_code'];
            $isEnabled = (bool) $item['is_enabled'];

            $isOtpMethod = in_array($authCode, [
                AuthSetting::CODE_EMAIL_OTP,
                AuthSetting::CODE_MOBILE_OTP,
                AuthSetting::CODE_WHATSAPP_OTP,
            ], true);

            if ($isOtpMethod && $isEnabled) {
                $existing = AuthSetting::where('auth_code', $authCode)->first();
                $attemptCheck = $item['Otpattempt'] ?? $existing?->otp_attempt;
                $resetCheck = $item['OtpresetTime'] ?? $existing?->otp_reset_time;
                $expiryCheck = $item['OtpexpiryTime'] ?? $existing?->otp_expiry_time;

                if ($attemptCheck === null || $resetCheck === null || $expiryCheck === null) {
                    return response()->json([
                        'result' => false,
                        'message' => 'OTP attempt, resend interval, and expiry time are required for enabled OTP methods.',
                        'errors' => [
                            'settings' => ['OTP attempt, resend interval, and expiry time are required for enabled OTP methods.'],
                        ],
                    ], 422);
                }
            }

            if ($authCode === AuthSetting::CODE_CAPTCHA && $isEnabled) {
                $captchaValidation = CaptchaConfiguration::validate();
                if (! $captchaValidation['valid']) {
                    return response()->json([
                        'result' => false,
                        'message' => $captchaValidation['message'],
                        'errors' => [
                            'settings' => [$captchaValidation['message']],
                        ],
                    ], 422);
                }
            }

            if ($authCode === AuthSetting::CODE_EMAIL_OTP && $isEnabled) {
                $mailConfigValidation = EmailOtpMailConfiguration::validate();
                if (! $mailConfigValidation['valid']) {
                    return response()->json([
                        'result' => false,
                        'message' => $mailConfigValidation['message'],
                        'errors' => [
                            'settings' => [$mailConfigValidation['message']],
                        ],
                    ], 422);
                }
            }

            if ($authCode === AuthSetting::CODE_MOBILE_OTP && $isEnabled) {
                $mobileConfigValidation = MobileOtpSmsConfiguration::validate();
                if (! $mobileConfigValidation['valid']) {
                    return response()->json([
                        'result' => false,
                        'message' => $mobileConfigValidation['message'],
                        'errors' => [
                            'settings' => [$mobileConfigValidation['message']],
                        ],
                    ], 422);
                }
            }

            if ($authCode === AuthSetting::CODE_WHATSAPP_OTP && $isEnabled) {
                $whatsAppConfigValidation = WhatsAppOtpConfiguration::validate();
                if (! $whatsAppConfigValidation['valid']) {
                    return response()->json([
                        'result' => false,
                        'message' => $whatsAppConfigValidation['message'],
                        'errors' => [
                            'settings' => [$whatsAppConfigValidation['message']],
                        ],
                    ], 422);
                }
            }

            if ($authCode === AuthSetting::CODE_TWO_FACTOR && $isEnabled) {
                $attempt = $item['Otpattempt'] ?? null;
                $expiry = $item['OtpexpiryTime'] ?? null;

                if ($attempt === null || $expiry === null) {
                    $existing = AuthSetting::where('auth_code', AuthSetting::CODE_TWO_FACTOR)->first();
                    $attempt ??= $existing?->otp_attempt;
                    $expiry ??= $existing?->otp_expiry_time;
                }

                if ($attempt === null || $expiry === null) {
                    return response()->json([
                        'result' => false,
                        'message' => '2FA attempts and expiry time are required when Two-Factor Authentication is enabled.',
                        'errors' => [
                            'settings' => ['2FA attempts and expiry time are required when Two-Factor Authentication is enabled.'],
                        ],
                    ], 422);
                }
            }
        }

        DB::beginTransaction();
        try {
            foreach ($data as $item) {
                $authCode = $item['auth_code'];
                $setting = null;
                if (! empty($item['id'])) {
                    $setting = AuthSetting::find($item['id']);
                }
                if (! $setting) {
                    $setting = AuthSetting::where('auth_code', $authCode)->first();
                }

                $attempt = $item['Otpattempt'] ?? null;
                $reset = $item['OtpresetTime'] ?? null;
                $expiry = $item['OtpexpiryTime'] ?? null;

                if ($authCode === AuthSetting::CODE_TWO_FACTOR && $expiry === null && $setting) {
                    $expiry = $setting->otp_expiry_time ?? 10;
                }

                if ($setting) {
                    $updateAttributes = [
                        'is_enabled' => $item['is_enabled'] ? 1 : 0,
                    ];
                    if (array_key_exists('Otpattempt', $item) && $item['Otpattempt'] !== null) {
                        $updateAttributes['otp_attempt'] = $attempt;
                    }
                    if (array_key_exists('OtpresetTime', $item) && $item['OtpresetTime'] !== null) {
                        $updateAttributes['otp_reset_time'] = $reset;
                    }
                    if (array_key_exists('OtpexpiryTime', $item) && $item['OtpexpiryTime'] !== null) {
                        $updateAttributes['otp_expiry_time'] = $expiry;
                    }
                    $setting->fill($updateAttributes);
                    $setting->save();
                } else {
                    $authName = $authCode === AuthSetting::CODE_REGISTRATION ? 'Signup / Registration' : $authCode;
                    AuthSetting::create([
                        'auth_code' => $authCode,
                        'auth_name' => $authName,
                        'is_enabled' => $item['is_enabled'] ? 1 : 0,
                        'otp_attempt' => $attempt,
                        'otp_reset_time' => $reset,
                        'otp_expiry_time' => $expiry,
                        'is_active' => 1,
                    ]);
                }
            }

            $twoFactorSetting = collect($data)
                ->firstWhere('auth_code', AuthSetting::CODE_TWO_FACTOR);

            if (is_array($twoFactorSetting)) {
                $this->syncUserTwoFactorRows((bool) $twoFactorSetting['is_enabled']);
            }

            DB::commit();

            return response()->json([
                'result' => true,
                'message' => 'Authentication settings updated successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Unable to update authentication settings', ['message' => $e->getMessage()]);

            return response()->json([
                'result' => false,
                'message' => 'Unable to update authentication settings. Please try again.',
            ], 500);
        }
    }

    protected function syncUserTwoFactorRows(bool $isEnabled): void
    {
        $now = Carbon::now();

        RbacSuite::userModel()::query()
            ->select('id')
            ->orderBy('id')
            ->chunk(200, function ($users) use ($isEnabled, $now): void {
                foreach ($users as $user) {
                    UserTwoFactor::query()->updateOrCreate(
                        ['user_id' => $user->id],
                        [
                            'is_active' => $isEnabled ? 1 : 0,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    );
                }
            });
    }

    protected function saveTwoFactorProfileSettings(array $data, bool $isTwoFactorGloballyEnabled): void
    {
        $google2faEnabled = array_key_exists('google2fa_enabled', $data)
            ? (bool) $data['google2fa_enabled']
            : $isTwoFactorGloballyEnabled;

        $targetUserId = Auth::id();
        if (! $targetUserId) {
            $targetUserId = (int) RbacSuite::userModel()::query()->orderBy('id')->value('id');
        }

        if ($targetUserId <= 0) {
            return;
        }

        $existing = UserTwoFactor::query()->where('user_id', $targetUserId)->first();

        if (! $existing) {
            $existing = $this->resolveTwoFactorProfile();
        }

        $existingSecret = (string) ($existing?->secret_key ?? '');

        // If a secret was explicitly provided in the request, use it.
        // Otherwise, ALWAYS preserve the existing secret so it is never overwritten or lost.
        $submittedSecret = trim((string) ($data['google2fa_secret'] ?? ''));
        if ($submittedSecret !== '') {
            $secret = $submittedSecret;
        } elseif ($existingSecret !== '') {
            $secret = $existingSecret;
        } elseif ($google2faEnabled) {
            $secret = app(Google2FA::class)->generateSecretKey();
        } else {
            $secret = null;
        }

        UserTwoFactor::query()->updateOrCreate(
            ['user_id' => $targetUserId],
            [
                'is_active' => $isTwoFactorGloballyEnabled ? 1 : 0,
                'is_enabled' => $google2faEnabled ? 1 : 0,
                'secret_key' => $secret,
                'updated_at' => Carbon::now(),
            ]
        );
    }

    protected function resolveTwoFactorProfile(): ?UserTwoFactor
    {
        $userId = Auth::id();
        if ($userId) {
            $profile = UserTwoFactor::query()->where('user_id', $userId)->first();
            if ($profile) {
                return $profile;
            }
        }

        return UserTwoFactor::query()->orderBy('id')->first();
    }

    /* =========================
       GET PASSWORD RULES
    ==========================*/
    public function getPasswordRules(Request $request)
    {
        PasswordRule::ensureDefaultRules();

        $rules = PasswordRule::where('is_active', 1)->get();

        return response()->json(
            $rules->map(function ($r) {
                return [
                    'ruleId' => $r->id,
                    'ruleCode' => $r->rule_code,
                    'ruleName' => $r->rule_name,
                    'ruleValue' => (int) $r->rule_value,
                    'isEnabled' => (bool) $r->is_enabled,
                ];
            })
        );
    }

    /* =========================
       UPDATE PASSWORD RULES
    ==========================*/
    public function updatePasswordRules(Request $request)
    {
        try {
            $rawRules = $request->input('rules', $request->all());
            if (Arr::isAssoc($rawRules) && (isset($rawRules['rule_code']) || isset($rawRules['ruleCode']))) {
                $rawRules = [$rawRules];
            }

            if (! is_array($rawRules)) {
                return response()->json([
                    'result' => false,
                    'message' => 'Invalid data format. Expected an array of rules.',
                ], 422);
            }

            $normalizedRules = [];
            foreach ($rawRules as $rule) {
                if (! is_array($rule)) {
                    continue;
                }

                $ruleCode = strtoupper(trim((string) ($rule['rule_code'] ?? $rule['ruleCode'] ?? '')));
                $isEnabled = filter_var($rule['is_enabled'] ?? $rule['isEnabled'] ?? false, FILTER_VALIDATE_BOOLEAN);

                $ruleValue = isset($rule['rule_value']) ? (int) $rule['rule_value'] : (isset($rule['ruleValue']) ? (int) $rule['ruleValue'] : null);
                if ($ruleValue === null || $ruleValue <= 0) {
                    $ruleValue = ($ruleCode === PasswordRule::RULE_MIN_LENGTH) ? 8 : 1;
                }

                $normalizedRules[] = [
                    'id' => (int) ($rule['id'] ?? $rule['ruleId'] ?? 0),
                    'rule_code' => $ruleCode,
                    'is_enabled' => $isEnabled,
                    'rule_value' => $ruleValue,
                ];
            }

            $validator = validator($normalizedRules, [
                '*' => 'required|array',
                '*.rule_code' => 'required|string|in:MIN_LENGTH,UPPERCASE,LOWERCASE,NUMBER,SPECIAL_CHAR',
                '*.is_enabled' => 'required|boolean',
                '*.rule_value' => 'required|integer|min:1',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'result' => false,
                    'message' => 'Validation error: '.implode(', ', Arr::flatten($validator->errors()->toArray())),
                    'errors' => $validator->errors(),
                ], 422);
            }

            $data = $validator->validated();

            DB::beginTransaction();

            $ruleNameMap = [
                PasswordRule::RULE_MIN_LENGTH => 'Minimum Length',
                PasswordRule::RULE_UPPERCASE => 'Uppercase Letters',
                PasswordRule::RULE_LOWERCASE => 'Lowercase Letters',
                PasswordRule::RULE_NUMBER => 'Numbers',
                PasswordRule::RULE_SPECIAL_CHAR => 'Special Characters',
            ];

            $updatedCount = 0;
            foreach ($data as $rule) {
                $ruleName = $ruleNameMap[$rule['rule_code']] ?? $rule['rule_code'];

                $ruleRecord = PasswordRule::firstOrNew(['rule_code' => $rule['rule_code']]);
                $ruleRecord->rule_name = $ruleName;
                $ruleRecord->rule_value = $rule['rule_value'];
                $ruleRecord->is_enabled = $rule['is_enabled'] ? 1 : 0;
                $ruleRecord->is_active = 1;
                $ruleRecord->save();

                $updatedCount++;
            }

            DB::commit();

            PasswordRule::clearCache();

            return response()->json([
                'result' => true,
                'message' => 'Password rules updated successfully',
                'updatedCount' => $updatedCount,
            ]);
        } catch (ValidationException $e) {
            DB::rollBack();
            Log::error('Validation error in updatePasswordRules:', $e->errors());

            return response()->json([
                'result' => false,
                'message' => 'Validation error: '.implode(', ', Arr::flatten($e->errors())),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error updating password rules:', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'result' => false,
                'message' => 'Unable to update password rules. Please try again.',
            ], 500);
        }
    }

    public function getRegistrationSettings(Request $request)
    {
        AuthSetting::ensureDefaultSettings();

        $setting = AuthSetting::where('auth_code', AuthSetting::CODE_REGISTRATION)
            ->where('is_active', 1)
            ->first();

        return response()->json([
            'authSettingId' => $setting?->id,
            'authCode' => AuthSetting::CODE_REGISTRATION,
            'isEnabled' => (bool) ($setting?->is_enabled ?? false),
        ]);
    }

    public function updateRegistrationSettings(Request $request)
    {
        $data = $request->validate([
            'isEnabled' => 'required|boolean',
        ]);

        AuthSetting::ensureDefaultSettings();

        $setting = AuthSetting::where('auth_code', AuthSetting::CODE_REGISTRATION)->first();
        if ($setting) {
            $setting->fill([
                'is_enabled' => $data['isEnabled'] ? 1 : 0,
            ]);
            $setting->save();
        }

        return response()->json([
            'result' => true,
            'message' => 'Registration setting updated successfully.',
            'isEnabled' => (bool) $data['isEnabled'],
        ]);
    }

    /* =========================
       USER MAC SETTINGS
    ==========================*/
    public function getUserMacSettings(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $query = RbacSuite::userModel()::query()
            ->select(['id', 'name', 'email', 'mobile_number'])
            ->with(['devices' => function ($q) {
                $q->orderByDesc('updated_at');
            }]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('mobile_number', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('name')->get();

        $totalUsers = RbacSuite::userModel()::query()->count();
        $configuredUsers = UserDevice::query()
            ->whereNotNull('device_mac')
            ->where('device_mac', '!=', '')
            ->distinct('user_id')
            ->count('user_id');
        $unconfiguredUsers = max(0, $totalUsers - $configuredUsers);

        $data = $users->map(function ($u) {
            $device = $u->devices->firstWhere(fn ($d) => ! empty($d->device_mac)) ?? $u->devices->first();
            $hasMac = ! empty($device?->device_mac);
            $isAuthorized = (bool) ($device?->is_authorized ?? true);

            $status = 'not_configured';
            $statusLabel = 'Not Configured';
            if ($hasMac) {
                if ($isAuthorized) {
                    $status = 'configured';
                    $statusLabel = 'Authorized';
                } else {
                    $status = 'disabled';
                    $statusLabel = 'Unauthorized';
                }
            }

            return [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'mobile_number' => $u->mobile_number,
                'device_id' => $device?->id,
                'device_name' => $device?->device_name ?? 'Authorized Device',
                'device_mac' => $device?->device_mac,
                'is_authorized' => $isAuthorized,
                'has_mac' => $hasMac,
                'status' => $status,
                'status_label' => $statusLabel,
            ];
        });

        return response()->json([
            'result' => true,
            'totalUsers' => $totalUsers,
            'configuredUsers' => $configuredUsers,
            'unconfiguredUsers' => $unconfiguredUsers,
            'users' => $data,
        ]);
    }

    public function updateUserMacSetting(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'device_mac' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
            'is_authorized' => ['nullable'],
            'device_id' => ['nullable', 'integer'],
        ], [
            'user_id.required' => 'User is required.',
            'user_id.exists' => 'The selected user does not exist.',
            'device_mac.required' => 'MAC address is required.',
        ]);

        $rawMac = trim((string) $validated['device_mac']);

        if (! $this->deviceAuthorizationService->isValidMac($rawMac)) {
            return response()->json([
                'result' => false,
                'message' => 'Invalid MAC address format. Example format: 00:1A:2B:3C:4D:5E',
                'errors' => [
                    'device_mac' => ['Invalid MAC address format. Example format: 00:1A:2B:3C:4D:5E'],
                ],
            ], 422);
        }

        $normalizedMac = $this->deviceAuthorizationService->normalizeMac($rawMac);
        $user = RbacSuite::userModel()::findOrFail($validated['user_id']);

        // Check for duplicate MAC assignment to another user
        $cleanMacDigits = strtoupper((string) preg_replace('/[^0-9A-Fa-f]/', '', $normalizedMac));
        $existingDeviceWithMac = UserDevice::query()
            ->where('user_id', '!=', $user->id)
            ->whereNotNull('device_mac')
            ->where('device_mac', '!=', '')
            ->with('user')
            ->get()
            ->first(function ($dev) use ($cleanMacDigits) {
                $devClean = strtoupper((string) preg_replace('/[^0-9A-Fa-f]/', '', (string) $dev->device_mac));

                return $devClean === $cleanMacDigits;
            });

        if ($existingDeviceWithMac !== null) {
            $assignedUserName = $existingDeviceWithMac->user?->name ?? 'another user';

            return response()->json([
                'result' => false,
                'message' => "The MAC address is already assigned to {$assignedUserName}.",
                'errors' => [
                    'device_mac' => ["This MAC address is already assigned to {$assignedUserName}."],
                ],
            ], 422);
        }

        $isAuthorized = true;
        if ($request->has('is_authorized')) {
            $isAuthorized = filter_var($request->input('is_authorized'), FILTER_VALIDATE_BOOLEAN);
        }

        $deviceName = ! empty($validated['device_name']) ? trim((string) $validated['device_name']) : 'Authorized Device';

        try {
            DB::beginTransaction();

            $device = null;
            if (! empty($validated['device_id'])) {
                $device = UserDevice::query()
                    ->where('user_id', $user->id)
                    ->where('id', $validated['device_id'])
                    ->first();
            }

            if ($device === null) {
                $device = UserDevice::query()
                    ->where('user_id', $user->id)
                    ->orderByDesc('updated_at')
                    ->first();
            }

            if ($device !== null) {
                // Update existing device record without creating duplicates
                $device->device_mac = $normalizedMac;
                $device->device_name = $deviceName;
                $device->is_authorized = $isAuthorized;
                $device->save();
            } else {
                // Register new device
                $registration = $this->deviceAuthorizationService->registerDevice(
                    $user,
                    $deviceName,
                    $normalizedMac,
                    $isAuthorized
                );
                $device = $registration['device'];
            }

            DB::commit();

            return response()->json([
                'result' => true,
                'message' => 'MAC address configuration saved successfully.',
                'device' => [
                    'id' => $device->id,
                    'user_id' => $user->id,
                    'device_name' => $device->device_name,
                    'device_mac' => $device->device_mac,
                    'is_authorized' => (bool) $device->is_authorized,
                ],
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Failed to save user MAC configuration: '.$e->getMessage(), [
                'user_id' => $user->id,
                'exception' => $e,
            ]);

            return response()->json([
                'result' => false,
                'message' => 'Failed to save MAC configuration due to a database error.',
            ], 500);
        }
    }

    public function deleteUserMacSetting(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'device_id' => ['nullable', 'integer'],
        ], [
            'user_id.required' => 'User is required.',
            'user_id.exists' => 'The selected user does not exist.',
        ]);

        $user = RbacSuite::userModel()::findOrFail($validated['user_id']);

        $device = null;
        if (! empty($validated['device_id'])) {
            $device = UserDevice::query()
                ->where('user_id', $user->id)
                ->where('id', $validated['device_id'])
                ->first();

            if ($device === null) {
                return response()->json([
                    'result' => false,
                    'message' => 'The specified device record does not exist or does not belong to this user.',
                ], 404);
            }
        } else {
            $device = UserDevice::query()
                ->where('user_id', $user->id)
                ->whereNotNull('device_mac')
                ->where('device_mac', '!=', '')
                ->first();

            if ($device === null) {
                return response()->json([
                    'result' => false,
                    'message' => 'No MAC address record found for this user.',
                ], 404);
            }
        }

        try {
            DB::beginTransaction();

            $deletedDeviceId = $device->id;
            $deletedMac = $device->device_mac;

            $device->delete();

            DB::commit();

            return response()->json([
                'result' => true,
                'message' => 'MAC address deleted successfully.',
                'user_id' => $user->id,
                'device_id' => $deletedDeviceId,
                'deleted_mac' => $deletedMac,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Failed to delete user MAC configuration: '.$e->getMessage(), [
                'user_id' => $user->id,
                'device_id' => $device->id ?? null,
                'exception' => $e,
            ]);

            return response()->json([
                'result' => false,
                'message' => 'Failed to delete MAC configuration due to a database error.',
            ], 500);
        }
    }

}
