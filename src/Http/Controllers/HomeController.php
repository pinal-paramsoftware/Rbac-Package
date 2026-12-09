<?php

namespace Parth\LaravelRbacSuite\Http\Controllers;

use Parth\LaravelRbacSuite\Models\PasswordRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function root()
    {
        return view('index');
    }

    /* Language Translation */
    public function lang($locale)
    {
        if ($locale) {
            App::setLocale($locale);
            Session::put('lang', $locale);
            Session::save();

            return redirect()->back()->with('locale', $locale);
        } else {
            return redirect()->back();
        }
    }

    /**
     * Change password for authenticated user.
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => PasswordRule::getValidationRules(true),
        ]);

        $user = $request->user();
        $user->password = Hash::make($request->password);
        $user->save();

        if ($request->wantsJson()) {
            return response()->json([
                'result' => true,
                'message' => 'Password changed successfully',
            ]);
        }

        return redirect()->back()->with('status', 'Password changed successfully');
    }
}
