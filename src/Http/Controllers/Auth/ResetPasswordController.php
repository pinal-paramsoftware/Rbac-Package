<?php

namespace Parth\LaravelRbacSuite\Http\Controllers\Auth;

use Illuminate\Contracts\View\Factory;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Parth\LaravelRbacSuite\Facades\RbacSuite;
use Parth\LaravelRbacSuite\Http\Controllers\BaseController;
use Parth\LaravelRbacSuite\Models\PasswordRule;

class ResetPasswordController extends BaseController
{
    use ResetsPasswords;

    /**
     * Where to redirect users after resetting their password.
     */
    public function redirectTo(): string
    {
        return RbacSuite::dashboardUrl();
    }

    /**
     * Display the password reset view for the given token.
     *
     * @param  string|null  $token
     * @return Factory|View
     */
    public function showResetForm(Request $request, $token = null)
    {
        return rbac_view('auth.passwords.reset')->with(
            ['token' => $token, 'email' => $request->email]
        );
    }

    /**
     * Get the password reset validation rules.
     *
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'token' => 'required',
            'email' => 'required|email',
            'password' => PasswordRule::getValidationRules(true),
        ];
    }
}
