<?php

namespace Parth\LaravelRbacSuite\Http\Controllers\Auth;

use Parth\LaravelRbacSuite\Http\Controllers\Controller;
use Parth\LaravelRbacSuite\Models\AuthSetting;
use Parth\LaravelRbacSuite\Models\PasswordRule;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    // Valid mobile number: optional +, then 8 to 15 digits, not starting with 0
    protected const MOBILE_NUMBER_REGEX = '/^\+?[1-9]\d{7,14}$/';

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = '/';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
        $this->middleware(function (Request $request, $next) {
            if (! AuthSetting::isRegistrationEnabled()) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Registration is currently disabled.',
                    ], 403);
                }

                return redirect()->route('login')->with('error', 'Registration is currently disabled.');
            }

            return $next($request);
        });
    }

    /**
     * Show the application registration form.
     */
    public function showRegistrationForm(): View|RedirectResponse
    {
        if (! AuthSetting::isRegistrationEnabled()) {
            return redirect()->route('login')->with('error', 'Registration is currently disabled.');
        }

        return view('auth.register');
    }

    /**
     * Handle a registration request for the application.
     */
    public function register(Request $request): RedirectResponse|JsonResponse
    {
        if (! AuthSetting::isRegistrationEnabled()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Registration is currently disabled.',
                ], 403);
            }

            return redirect()->route('login')->with('error', 'Registration is currently disabled.');
        }

        $input = $request->all();
        if (isset($input['email']) && is_string($input['email'])) {
            $input['email'] = strtolower(trim($input['email']));
        }
        if (isset($input['mobile_number']) && is_string($input['mobile_number'])) {
            $input['mobile_number'] = trim($input['mobile_number']);
        }
        if (isset($input['name']) && is_string($input['name'])) {
            $input['name'] = trim($input['name']);
        }

        $this->validator($input)->validate();

        try {
            $user = $this->create($input);
            event(new Registered($user));
        } catch (QueryException $e) {
            if ($e->getCode() == 23000 || str_contains($e->getMessage(), 'users_email_unique')) {
                throw ValidationException::withMessages([
                    'email' => ['This email address is already registered.'],
                ]);
            }

            throw $e;
        } catch (\RuntimeException $e) {
            // real error goes to the log only, user gets a simple message
            Log::error('Registration failed', ['message' => $e->getMessage()]);
            $userMessage = 'Registration failed. Please try again later or contact the administrator.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $userMessage,
                ], 500);
            }

            return redirect()->back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', $userMessage)
                ->withErrors(['role' => $userMessage]);
        }

        $this->guard()->login($user);

        if ($response = $this->registered($request, $user)) {
            return $response;
        }

        return $request->wantsJson()
                    ? new JsonResponse(['message' => 'Registration successful!'], 201)
                    : redirect($this->redirectPath())->with('status', 'Registration successful!');
    }

    /**
     * The user has been registered.
     *
     * @param  mixed  $user
     * @return mixed
     */
    protected function registered(Request $request, $user)
    {
        if ($request->wantsJson()) {
            return new JsonResponse([
                'message' => 'Registration successful!',
                'user' => $user,
            ], 201);
        }

        return redirect($this->redirectPath())->with('status', 'Registration successful!');
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @param  array<string, mixed>  $data
     */
    protected function validator(array $data): ValidatorContract
    {
        if (isset($data['email']) && is_string($data['email'])) {
            $data['email'] = strtolower(trim($data['email']));
        }
        if (isset($data['mobile_number']) && is_string($data['mobile_number'])) {
            $data['mobile_number'] = trim($data['mobile_number']);
        }
        if (isset($data['name']) && is_string($data['name'])) {
            $data['name'] = trim($data['name']);
        }

        return Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                function ($attribute, $value, $fail) {
                    if (! is_string($value) || trim($value) === '') {
                        return;
                    }
                    $normalized = strtolower(trim($value));
                    if (User::whereRaw('LOWER(email) = ?', [$normalized])->exists()) {
                        $fail('This email address is already registered.');
                    }
                },
            ],
            'mobile_number' => [
                'required',
                'string',
                'regex:'.static::MOBILE_NUMBER_REGEX,
                function ($attribute, $value, $fail) {
                    if (! is_string($value) || trim($value) === '') {
                        return;
                    }
                    $trimmed = trim($value);
                    // the same number with or without the leading +
                    $digits = ltrim($trimmed, '+');

                    if (User::whereIn('mobile_number', [$digits, '+'.$digits])->exists()) {
                        $fail('This mobile number is already registered.');
                    }
                },
            ],
            'password' => PasswordRule::getValidationRules(true),
        ], [
            'email.required' => 'The email field is required.',
            'email.email' => 'The email must be a valid email address.',
            'email.unique' => 'This email address is already registered.',
            'mobile_number.required' => 'The mobile number field is required.',
            'mobile_number.regex' => 'Please enter a valid mobile number: 8 to 15 digits, with the country code (for example +14155552671).',
            'mobile_number.unique' => 'This mobile number is already registered.',
        ]);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @param  array<string, mixed>  $data
     */
    protected function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $role = Role::where('guard_name', 'web')->where('name', 'user')->first()
                ?? Role::where('guard_name', 'web')->where('name', 'User')->first();

            if (! $role) {
                throw new \RuntimeException('Default user role is not configured.');
            }

            $user = User::create([
                'name' => trim((string) $data['name']),
                'email' => strtolower(trim((string) $data['email'])),
                'mobile_number' => trim((string) $data['mobile_number']),
                'password' => Hash::make($data['password']),
                'is_active' => true,
            ]);

            $user->assignRole($role);

            return $user;
        });
    }
}
