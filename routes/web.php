<?php

use Parth\LaravelRbacSuite\Http\Controllers\Auth\ConfirmPasswordController;
use Parth\LaravelRbacSuite\Http\Controllers\Auth\ForgotPasswordController;
use Parth\LaravelRbacSuite\Http\Controllers\Auth\LoginController;
use Parth\LaravelRbacSuite\Http\Controllers\Auth\RegisterController;
use Parth\LaravelRbacSuite\Http\Controllers\Auth\ResetPasswordController;
use Parth\LaravelRbacSuite\Http\Controllers\AuthSettingController;
use Parth\LaravelRbacSuite\Http\Controllers\HomeController;
use Parth\LaravelRbacSuite\Http\Controllers\Master\UserController;
use Parth\LaravelRbacSuite\Http\Controllers\PermissionController;
use Parth\LaravelRbacSuite\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Standard Auth Routes (includes login, register, password reset, etc.)
// Standard Auth Routes

/* all cache clear route start */

Route::get('/clear', function () {
    abort_unless(auth()->user()->isAdmin(), 403);

    Artisan::call('cache:clear');
    Artisan::call('config:clear');
    Artisan::call('config:cache');
    Artisan::call('view:clear');

    return 'Cleared!';
})->middleware('auth');
/* all cache clear route end */

// In web.php
// Login, logout, registration and password routes. They are written out here because
// Auth::routes() needs the laravel/ui package, which a plain Laravel project does not have.
Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('login', [LoginController::class, 'login']);
Route::post('logout', [LoginController::class, 'logout'])->name('logout');
Route::get('register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('register', [RegisterController::class, 'register']);
Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('password/reset', [ResetPasswordController::class, 'reset'])->name('password.update');
Route::get('password/confirm', [ConfirmPasswordController::class, 'showConfirmForm'])->name('password.confirm');
Route::post('password/confirm', [ConfirmPasswordController::class, 'confirm']);

// Captcha route
Route::get('/captcha', [LoginController::class, 'generateCaptcha'])->name('captcha');

// Email OTP routes
Route::get('/otp-verify', [LoginController::class, 'showOtpForm'])->name('otp.form');
Route::post('/otp-verify', [LoginController::class, 'verifyOtp'])->name('otp.verify');
Route::post('/otp-resend', [LoginController::class, 'resendOtp'])->name('otp.resend');

// Mobile OTP routes
Route::get('/mobile-otp-verify', [LoginController::class, 'showMobileOtpForm'])
    ->name('mobile.otp.form');
Route::post('/mobile-otp-verify', [LoginController::class, 'verifyMobileOtp'])
    ->name('mobile.otp.verify');
Route::post('/mobile-otp-resend', [LoginController::class, 'resendMobileOtp'])
    ->name('mobile.otp.resend');

// WhatsApp OTP routes
Route::get('/whatsapp-otp-verify', [LoginController::class, 'showWhatsAppOtpForm'])
    ->name('whatsapp.otp.form');
Route::post('/whatsapp-otp-verify', [LoginController::class, 'verifyWhatsAppOtp'])
    ->name('whatsapp.otp.verify');
Route::post('/whatsapp-otp-resend', [LoginController::class, 'resendWhatsAppOtp'])
    ->name('whatsapp.otp.resend');

// Two Factor routes
Route::get('/two-factor', [LoginController::class, 'showTwoFactorForm'])->name('twofa.form');
Route::get('/two-factor-verify', [LoginController::class, 'showTwoFactorVerify'])->name('twofa.verify.form');
Route::post('/two-factor', [LoginController::class, 'verifyTwoFactor'])->name('twofa.verify');

// Home route
Route::get('/', [HomeController::class, 'root'])->name('home')->middleware(['auth', 'can:dashboard-view']);
// Language Translation
Route::get('index/{locale}', [HomeController::class, 'lang']);

Route::post('/change-password', [HomeController::class, 'changePassword'])->name('password.change')->middleware('auth');
Route::post('/password/change', [HomeController::class, 'changePassword'])->middleware('auth');

// Route::get('/settings', [AuthSettingController::class, 'index'])->name('authsettings');
// Route::put('settings', [AuthSettingController::class, 'update'])->name('settings.update');

// Role and Permission Routes
Route::middleware(['auth'])->group(function () {
    Route::get('roles', [RoleController::class, 'index'])->middleware('can:role-view')->name('roles.index');
    Route::get('roles/create', [RoleController::class, 'create'])->middleware('can:role-create')->name('roles.create');
    Route::post('roles', [RoleController::class, 'store'])->middleware('can:role-create')->name('roles.store');
    Route::get('roles/{id}', [RoleController::class, 'show'])->middleware('can:role-view')->name('roles.show');
    Route::get('roles/{id}/edit', [RoleController::class, 'edit'])->middleware('can:role-edit')->name('roles.edit');
    Route::put('roles/{id}', [RoleController::class, 'update'])->middleware('can:role-edit')->name('roles.update');
    Route::delete('roles/{id}', [RoleController::class, 'destroy'])->middleware('can:role-delete')->name('roles.destroy');
});

Route::middleware(['auth'])->group(function () {
    Route::get('permissions', [PermissionController::class, 'index'])->middleware('can:permission-view')->name('permissions.index');
    Route::get('permissions/create', [PermissionController::class, 'create'])->middleware('can:permission-create')->name('permissions.create');
    Route::post('permissions', [PermissionController::class, 'store'])->middleware('can:permission-create')->name('permissions.store');
    Route::get('permissions/{id}', [PermissionController::class, 'show'])->middleware('can:permission-view')->name('permissions.show');
    Route::get('permissions/{id}/edit', [PermissionController::class, 'edit'])->middleware('can:permission-edit')->name('permissions.edit');
    Route::put('permissions/{id}', [PermissionController::class, 'update'])->middleware('can:permission-edit')->name('permissions.update');
    Route::delete('permissions/{id}', [PermissionController::class, 'destroy'])->middleware('can:permission-delete')->name('permissions.destroy');
});

// User Master Routes
Route::prefix('master/user')->name('master.user.')->middleware(['auth'])->group(function () {
    Route::get('/', [UserController::class, 'index'])->middleware('can:user-view')->name('index');
    Route::get('/create', [UserController::class, 'create'])->middleware('can:user-create')->name('create');
    Route::post('/', [UserController::class, 'store'])->middleware('can:user-create')->name('store');
    Route::get('/{user}', [UserController::class, 'show'])->middleware('can:user-view')->name('show');
    Route::get('/{user}/edit', [UserController::class, 'edit'])->middleware('can:user-edit')->name('edit');
    Route::match(['put', 'patch'], '/{user}', [UserController::class, 'update'])->middleware('can:user-edit')->name('update');
    Route::delete('/{user}', [UserController::class, 'destroy'])->middleware('can:user-delete')->name('destroy');
    Route::post('/{user}/change-password', [UserController::class, 'changePassword'])->middleware('can:user-password-change')->name('change-password');
    Route::match(['post', 'patch'], '/{user}/toggle-status', [UserController::class, 'toggleStatus'])->middleware('can:user-edit')->name('toggle-status');
});

// Authentication & Password Settings (Admin Console)
Route::prefix('auth-settings')->middleware(['auth'])->group(function () {

    // View settings: needs auth_setting-view
    Route::middleware('can:auth_setting-view')->group(function () {
        Route::get('/', [AuthSettingController::class, 'index'])->name('auth.settings');
        Route::get('/get-authentication-settings', [AuthSettingController::class, 'getAuthenticationSettings'])->name('getAuthenticationSettings');
        Route::get('/get-smtp-settings', [AuthSettingController::class, 'getSmtpSettings'])->name('getSmtpSettings');
        Route::get('/get-two-factor-settings', [AuthSettingController::class, 'getTwoFactorSettings'])->name('getTwoFactorSettings');
        Route::get('/get-whatsapp-gateway-settings', [AuthSettingController::class, 'getWhatsAppGatewaySettings'])->name('getWhatsAppGatewaySettings');
        Route::get('/get-mobile-otp-gateway-settings', [AuthSettingController::class, 'getMobileOtpGatewaySettings'])->name('getMobileOtpGatewaySettings');
        Route::get('/get-captcha-settings', [AuthSettingController::class, 'getCaptchaSettings'])->name('getCaptchaSettings');
        Route::get('/get-password-rules', [AuthSettingController::class, 'getPasswordRules'])->name('getPasswordRules');
        Route::get('/get-registration-settings', [AuthSettingController::class, 'getRegistrationSettings'])->name('getRegistrationSettings');
        Route::get('/get-user-mac-settings', [AuthSettingController::class, 'getUserMacSettings'])->name('getUserMacSettings');
    });

    // Change settings: needs auth_setting-edit
    Route::middleware('can:auth_setting-edit')->group(function () {
        Route::post('/update-authentication-settings', [AuthSettingController::class, 'updateAuthenticationSettings'])->name('updateAuthenticationSettings');
        Route::post('/update-smtp-settings', [AuthSettingController::class, 'updateSmtpSettings'])->name('updateSmtpSettings');
        Route::post('/send-test-email', [AuthSettingController::class, 'sendTestEmail'])->name('sendTestEmail');
        Route::post('/update-two-factor-settings', [AuthSettingController::class, 'updateTwoFactorSettings'])->name('updateTwoFactorSettings');
        Route::post('/update-whatsapp-gateway-settings', [AuthSettingController::class, 'updateWhatsAppGatewaySettings'])->name('updateWhatsAppGatewaySettings');
        Route::post('/update-mobile-otp-gateway-settings', [AuthSettingController::class, 'updateMobileOtpGatewaySettings'])->name('updateMobileOtpGatewaySettings');
        Route::post('/update-captcha-settings', [AuthSettingController::class, 'updateCaptchaSettings'])->name('updateCaptchaSettings');
        Route::post('/update-password-rules', [AuthSettingController::class, 'updatePasswordRules'])->name('updatePasswordRules');
        Route::post('/update-registration-settings', [AuthSettingController::class, 'updateRegistrationSettings'])->name('updateRegistrationSettings');
        Route::post('/update-user-mac-setting', [AuthSettingController::class, 'updateUserMacSetting'])->name('updateUserMacSetting');
        Route::match(['post', 'delete'], '/delete-user-mac-setting', [AuthSettingController::class, 'deleteUserMacSetting'])->name('deleteUserMacSetting');
    });
});
