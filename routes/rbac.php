<?php

use Illuminate\Support\Facades\Route;
use Parth\LaravelRbacSuite\Http\Controllers\Auth\ConfirmPasswordController;
use Parth\LaravelRbacSuite\Http\Controllers\Auth\ForgotPasswordController;
use Parth\LaravelRbacSuite\Http\Controllers\Auth\LoginController;
use Parth\LaravelRbacSuite\Http\Controllers\Auth\RegisterController;
use Parth\LaravelRbacSuite\Http\Controllers\Auth\ResetPasswordController;
use Parth\LaravelRbacSuite\Http\Controllers\Auth\VerificationController;
use Parth\LaravelRbacSuite\Http\Controllers\AuthSettingController;
use Parth\LaravelRbacSuite\Http\Controllers\DashboardController;
use Parth\LaravelRbacSuite\Http\Controllers\PermissionController;
use Parth\LaravelRbacSuite\Http\Controllers\RoleController;
use Parth\LaravelRbacSuite\Http\Controllers\RootRedirectController;
use Parth\LaravelRbacSuite\Http\Controllers\UserController;

/*
|--------------------------------------------------------------------------
| RBAC Suite & Authentication Pipeline Routes
|--------------------------------------------------------------------------
|
| Routes use the package controllers directly. After php artisan rbac:install
| (which publishes the controllers), your classes under App\Http\Controllers\Rbac are
| used instead automatically (bound in RbacSuiteServiceProvider).
|
*/

// =========================================================================
// 1. PUBLIC AUTHENTICATION & MULTI-STAGE PIPELINE ROUTES
// =========================================================================

// Application Root ('/') - Directs guest to /login or authenticated user to dashboard
if (config('rbac-suite.routes.redirect_root', true)) {
    Route::get('/', RootRedirectController::class)->name('rbac.root');
}

// Login & Logout
Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('login', [LoginController::class, 'login']);
Route::post('logout', [LoginController::class, 'logout'])->name('logout');

// Captcha Challenge
Route::get('captcha', [LoginController::class, 'generateCaptcha'])->name('captcha');

// Stage 2: Email OTP Verification
Route::get('otp-verify', [LoginController::class, 'showOtpForm'])->name('otp.form');
Route::post('otp-verify', [LoginController::class, 'verifyOtp'])->name('otp.verify');
Route::post('otp-resend', [LoginController::class, 'resendOtp'])->name('otp.resend');

// Stage 2: Mobile OTP Verification
Route::get('mobile-otp-verify', [LoginController::class, 'showMobileOtpForm'])->name('mobile.otp.form');
Route::post('mobile-otp-verify', [LoginController::class, 'verifyMobileOtp'])->name('mobile.otp.verify');
Route::post('mobile-otp-resend', [LoginController::class, 'resendMobileOtp'])->name('mobile.otp.resend');

// Stage 2: WhatsApp OTP Verification
Route::get('whatsapp-otp-verify', [LoginController::class, 'showWhatsAppOtpForm'])->name('whatsapp.otp.form');
Route::post('whatsapp-otp-verify', [LoginController::class, 'verifyWhatsAppOtp'])->name('whatsapp.otp.verify');
Route::post('whatsapp-otp-resend', [LoginController::class, 'resendWhatsAppOtp'])->name('whatsapp.otp.resend');

// Stage 2: Google Authenticator Two-Factor TOTP
Route::get('two-factor', [LoginController::class, 'showTwoFactorForm'])->name('twofa.form');
Route::get('two-factor-verify', [LoginController::class, 'showTwoFactorVerify'])->name('twofa.verify.form');
Route::post('two-factor', [LoginController::class, 'verifyTwoFactor'])->name('twofa.verify');

// Password Reset Routes
Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('password/reset', [ResetPasswordController::class, 'reset'])->name('password.update');

// Password Confirmation Routes
Route::get('password/confirm', [ConfirmPasswordController::class, 'showConfirmForm'])->name('password.confirm');
Route::post('password/confirm', [ConfirmPasswordController::class, 'confirm']);

// Email Verification Routes
Route::get('email/verify', [VerificationController::class, 'show'])->name('verification.notice');
Route::get('email/verify/{id}/{hash}', [VerificationController::class, 'verify'])->name('verification.verify');
Route::post('email/resend', [VerificationController::class, 'resend'])->name('verification.resend');

// Registration Routes
Route::get('register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('register', [RegisterController::class, 'register']);

// =========================================================================
// 2. CORE RBAC & SETTINGS PROTECTED ROUTES (AUTH MIDDLEWARE & GATE CHECKS)
// =========================================================================
Route::middleware(['auth'])->group(function () {

    // Main Dashboard Route
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Authentication & Password Settings (Admin Console)
    Route::prefix('AuthPasswordSetting')->group(function () {

        // View settings: needs auth_setting-view
        Route::middleware('can:auth_setting-view')->group(function () {
            Route::get('/', [AuthSettingController::class, 'index'])->name('auth.settings');
            Route::get('/GetAuthenticationSettings', [AuthSettingController::class, 'getAuthenticationSettings'])->name('getAuthenticationSettings');
            Route::get('/GetSmtpSettings', [AuthSettingController::class, 'getSmtpSettings'])->name('getSmtpSettings');
            Route::get('/GetEmailSettings', [AuthSettingController::class, 'getSmtpSettings'])->name('getEmailSettings');
            Route::get('/GetTwoFactorSettings', [AuthSettingController::class, 'getTwoFactorSettings'])->name('getTwoFactorSettings');
            Route::get('/GetWhatsAppGatewaySettings', [AuthSettingController::class, 'getWhatsAppGatewaySettings'])->name('getWhatsAppGatewaySettings');
            Route::get('/GetMobileOtpGatewaySettings', [AuthSettingController::class, 'getMobileOtpGatewaySettings'])->name('getMobileOtpGatewaySettings');
            Route::get('/GetSmsGatewaySettings', [AuthSettingController::class, 'getSmsGatewaySettings'])->name('getSmsGatewaySettings');
            Route::get('/GetCaptchaSettings', [AuthSettingController::class, 'getCaptchaSettings'])->name('getCaptchaSettings');
            Route::get('/GetPasswordRules', [AuthSettingController::class, 'getPasswordRules'])->name('getPasswordRules');
            Route::get('/GetRegistrationSettings', [AuthSettingController::class, 'getRegistrationSettings'])->name('getRegistrationSettings');
            Route::get('/GetUserMacSettings', [AuthSettingController::class, 'getUserMacSettings'])->name('getUserMacSettings');
        });

        // Change settings: needs auth_setting-edit
        Route::middleware('can:auth_setting-edit')->group(function () {
            Route::post('/UpdateAuthenticationSettings', [AuthSettingController::class, 'updateAuthenticationSettings'])->name('updateAuthenticationSettings');
            Route::post('/UpdateSmtpSettings', [AuthSettingController::class, 'updateSmtpSettings'])->name('updateSmtpSettings');
            Route::post('/UpdateEmailSettings', [AuthSettingController::class, 'updateEmailSettings'])->name('updateEmailSettings');
            Route::post('/TestEmail', [AuthSettingController::class, 'sendTestEmail'])->name('testEmail');
            Route::post('/SendTestEmail', [AuthSettingController::class, 'sendTestEmail'])->name('sendTestEmail');
            Route::post('/UpdateTwoFactorSettings', [AuthSettingController::class, 'updateTwoFactorSettings'])->name('updateTwoFactorSettings');
            Route::post('/UpdateWhatsAppGatewaySettings', [AuthSettingController::class, 'updateWhatsAppGatewaySettings'])->name('updateWhatsAppGatewaySettings');
            Route::post('/UpdateMobileOtpGatewaySettings', [AuthSettingController::class, 'updateMobileOtpGatewaySettings'])->name('updateMobileOtpGatewaySettings');
            Route::post('/UpdateSmsGatewaySettings', [AuthSettingController::class, 'updateSmsGatewaySettings'])->name('updateSmsGatewaySettings');
            Route::post('/UpdateCaptchaSettings', [AuthSettingController::class, 'updateCaptchaSettings'])->name('updateCaptchaSettings');
            Route::post('/UpdatePasswordRules', [AuthSettingController::class, 'updatePasswordRules'])->name('updatePasswordRules');
            Route::post('/UpdateRegistrationSettings', [AuthSettingController::class, 'updateRegistrationSettings'])->name('updateRegistrationSettings');
            Route::post('/UpdateUserMacSetting', [AuthSettingController::class, 'updateUserMacSetting'])->name('updateUserMacSetting');
            Route::match(['post', 'delete'], '/DeleteUserMacSetting', [AuthSettingController::class, 'deleteUserMacSetting'])->name('deleteUserMacSetting');
        });
    });

    // Role Management Routes
    Route::get('roles', [RoleController::class, 'index'])->middleware('can:role-view')->name('roles.index');
    Route::get('roles/create', [RoleController::class, 'create'])->middleware('can:role-create')->name('roles.create');
    Route::post('roles', [RoleController::class, 'store'])->middleware('can:role-create')->name('roles.store');
    Route::get('roles/{id}', [RoleController::class, 'show'])->middleware('can:role-view')->name('roles.show');
    Route::get('roles/{id}/edit', [RoleController::class, 'edit'])->middleware('can:role-edit')->name('roles.edit');
    Route::put('roles/{id}', [RoleController::class, 'update'])->middleware('can:role-edit')->name('roles.update');
    Route::delete('roles/{id}', [RoleController::class, 'destroy'])->middleware('can:role-delete')->name('roles.destroy');

    // Permission Management Routes
    Route::get('permissions', [PermissionController::class, 'index'])->middleware('can:permission-view')->name('permissions.index');
    Route::get('permissions/create', [PermissionController::class, 'create'])->middleware('can:permission-create')->name('permissions.create');
    Route::post('permissions', [PermissionController::class, 'store'])->middleware('can:permission-create')->name('permissions.store');
    Route::get('permissions/{id}', [PermissionController::class, 'show'])->middleware('can:permission-view')->name('permissions.show');
    Route::get('permissions/{id}/edit', [PermissionController::class, 'edit'])->middleware('can:permission-edit')->name('permissions.edit');
    Route::put('permissions/{id}', [PermissionController::class, 'update'])->middleware('can:permission-edit')->name('permissions.update');
    Route::delete('permissions/{id}', [PermissionController::class, 'destroy'])->middleware('can:permission-delete')->name('permissions.destroy');

    // User Master Routes
    Route::prefix('master/user')->name('master.user.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->middleware('can:user-view')->name('index');
        Route::get('/create', [UserController::class, 'create'])->middleware('can:user-create')->name('create');
        Route::post('/', [UserController::class, 'store'])->middleware('can:user-create')->name('store');
        Route::get('/{user}', [UserController::class, 'show'])->middleware('can:user-view')->name('show');
        Route::get('/{user}/edit', [UserController::class, 'edit'])->middleware('can:user-edit')->name('edit');
        Route::match(['put', 'patch'], '/{user}', [UserController::class, 'update'])->middleware('can:user-edit')->name('update');
        Route::delete('/{user}', [UserController::class, 'destroy'])->middleware('can:user-delete')->name('destroy');
        Route::post('/{user}/restore', [UserController::class, 'restore'])->middleware('can:user-delete')->name('restore');
        Route::post('/{user}/change-password', [UserController::class, 'changePassword'])->middleware('can:user-password-change')->name('change-password');
        Route::match(['post', 'patch'], '/{user}/toggle-status', [UserController::class, 'toggleStatus'])->middleware('can:user-edit')->name('toggle-status');
    });

});
