<?php

namespace Parth\LaravelRbacSuite\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Parth\LaravelRbacSuite\Support\RbacSuite;

class RootRedirectController extends BaseController
{
    /**
     * '/': guests go to the login page, logged-in users to the dashboard.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        if (! Auth::guard(config('rbac-suite.guard', 'web'))->check()) {
            return redirect()->route('login');
        }

        return redirect()->to(RbacSuite::dashboardUrl());
    }
}
