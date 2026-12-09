<?php

namespace Parth\LaravelRbacSuite\Http\Controllers\Master;

use Parth\LaravelRbacSuite\Http\Controllers\Controller;
use Parth\LaravelRbacSuite\Models\PasswordRule;
use App\Models\User;
use Parth\LaravelRbacSuite\Rules\ConfiguredPasswordRule;
use Exception;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{
    // Only an admin can see or give this role
    protected const ADMIN_ROLE = 'Admin';

    // Valid mobile number: optional +, then 8 to 15 digits, not starting with 0
    protected const MOBILE_NUMBER_REGEX = '/^\+?[1-9]\d{7,14}$/';

    /**
     * Display a listing of the users (Web view & Yajra DataTable AJAX).
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $users = User::with('roles')
                ->select([
                    'id',
                    'name',
                    'email',
                    'mobile_number',
                    'is_active',
                    'created_at',
                ]);

            // the logged-in user's rights are the same for every row: check them once here
            $viewer = auth()->user();
            $viewerIsAdmin = $viewer->isAdmin();
            $canView = $viewer->can('user-view');
            $canEdit = $viewer->can('user-edit');
            $canChangePassword = $viewer->can('user-password-change');
            $canDelete = $viewer->can('user-delete');

            return DataTables::of($users)
                ->addIndexColumn()
                ->addColumn('role', function (User $user) {
                    $roles = $user->roles->pluck('name');
                    if ($roles->isEmpty()) {
                        return '<span class="badge bg-secondary">No Role</span>';
                    }

                    return $roles->map(function ($role) {
                        return '<span class="badge bg-info me-1">'.e($role).'</span>';
                    })->implode(' ');
                })
                ->addColumn('status', function (User $user) use ($canEdit) {
                    if ($user->trashed()) {
                        return '<span class="badge bg-secondary">Deleted</span>';
                    }

                    $isAdmin = $user->isAdmin();
                    $isDisabled = $isAdmin || ! $canEdit;
                    $isActive = (bool) $user->is_active;

                    $checkedAttr = $isActive ? 'checked' : '';
                    $disabledAttr = $isDisabled ? 'disabled' : '';
                    $badgeClass = $isActive ? 'bg-success' : 'bg-danger';
                    $badgeText = $isActive ? 'Active' : 'Inactive';

                    $tooltipAttr = '';
                    if ($isAdmin) {
                        $tooltipAttr = 'data-bs-toggle="tooltip" title="Admin users cannot be activated or deactivated"';
                    } elseif (! $canEdit) {
                        $tooltipAttr = 'data-bs-toggle="tooltip" title="Permission required to change status"';
                    }

                    return sprintf(
                        '<div class="d-flex align-items-center gap-2" %s>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input user-status-toggle" 
                                       type="checkbox" 
                                       role="switch" 
                                       id="userStatus_%s" 
                                       data-id="%s" 
                                       data-name="%s" 
                                       data-url="%s" 
                                       %s %s>
                            </div>
                            <span class="badge %s user-status-badge-%s">%s</span>
                        </div>',
                        $tooltipAttr,
                        $user->id,
                        $user->id,
                        e($user->name),
                        route('master.user.toggle-status', Crypt::encrypt($user->id)),
                        $checkedAttr,
                        $disabledAttr,
                        $badgeClass,
                        $user->id,
                        $badgeText
                    );
                })
                ->filterColumn('status', function ($query, $keyword) {
                    if (stripos($keyword, 'act') !== false && stripos($keyword, 'inact') === false) {
                        $query->where('users.is_active', true);
                    } elseif (stripos($keyword, 'inact') !== false) {
                        $query->where('users.is_active', false);
                    }
                })
                ->editColumn('created_at', function (User $user) {
                    return $user->created_at ? $user->created_at->format('d M Y, h:i A') : '-';
                })
                ->editColumn('mobile_number', function (User $user) {
                    return $user->mobile_number ?: '-';
                })
                ->addColumn('action', function (User $user) use ($viewerIsAdmin, $canView, $canEdit, $canChangePassword, $canDelete) {
                    $actions = '<div class="d-flex justify-content-center align-items-center gap-1">';
                    // URLs carry the encrypted ID, never the plain number
                    $encryptedId = Crypt::encrypt($user->id);

                    if ($canView) {
                        $actions .= sprintf(
                            '<button type="button" class="btn btn-sm btn-info btn-view-user" data-id="%s" data-bs-toggle="tooltip" title="View User"><i class="uil uil-eye"></i></button>',
                            $encryptedId
                        );
                    }

                    // Admin row: only Admin can see Edit and Change Password buttons
                    $isAdmin = $user->isAdmin();
                    $canTouchUser = ! $isAdmin || $viewerIsAdmin;

                    if ($canEdit && $canTouchUser) {
                        $editUrl = route('master.user.edit', $encryptedId);
                        $actions .= sprintf(
                            '<a href="%s" class="btn btn-sm btn-warning" data-bs-toggle="tooltip" title="Edit User"><i class="uil uil-edit"></i></a>',
                            $editUrl
                        );
                    }

                    if ($canChangePassword && $canTouchUser) {
                        $actions .= sprintf(
                            '<button type="button" class="btn btn-sm btn-dark btn-change-password" data-id="%s" data-name="%s" data-email="%s" data-url="%s" data-bs-toggle="tooltip" title="Change Password"><i class="uil uil-key-skeleton"></i></button>',
                            $user->id,
                            e($user->name),
                            e($user->email),
                            route('master.user.change-password', $encryptedId)
                        );
                    }

                    if ($canDelete && ! $isAdmin) {
                        $deleteUrl = route('master.user.destroy', $encryptedId);

                        $actions .= sprintf(
                            '<button type="button" class="btn btn-sm btn-danger btn-delete-user" data-id="%s" data-url="%s" data-name="%s" data-bs-toggle="tooltip" title="Delete User"><i class="uil uil-trash-alt"></i></button>',
                            $user->id,
                            $deleteUrl,
                            e($user->name)
                        );
                    }

                    $actions .= '</div>';

                    return $actions;
                })
                ->rawColumns(['role', 'status', 'action'])
                ->make(true);
        }

        return view('master.user.index');
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(): View
    {
        $user = new User;
        $user->is_active = true;
        $roles = Role::orderBy('name')->get();

        // Only Admin can see the Admin role in the dropdown
        if (! auth()->user()->isAdmin()) {
            $roles = $roles->reject(fn ($role) => strcasecmp($role->name, static::ADMIN_ROLE) === 0);
        }
        $isEdit = false;
        $selectedRole = '';

        return view('master.user.create', compact('user', 'roles', 'isEdit', 'selectedRole'));
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'mobile_number' => [
                'nullable',
                'string',
                'regex:'.static::MOBILE_NUMBER_REGEX,
            ],
            'password' => PasswordRule::getValidationRules(true),
            'role' => ['required', 'string', 'exists:roles,name'],
            'is_active' => ['nullable', 'boolean'],
            'address' => ['nullable', 'string', 'max:500'],
        ], [
            'email.unique' => 'This email address is already registered.',
            'mobile_number.regex' => 'Please enter a valid mobile number: 8 to 15 digits, with the country code (for example +14155552671).',
            'role.required' => 'Please select a role.',
            'role.exists' => 'The selected role is invalid.',
            'is_active.boolean' => 'The active status must be Active or Inactive.',
        ]);

        // Only Admin can make a new Admin user
        if (! auth()->user()->isAdmin() && strcasecmp($request->input('role'), static::ADMIN_ROLE) === 0) {
            throw ValidationException::withMessages(['role' => 'Only Admin can assign the Admin role.']);
        }

        DB::beginTransaction();

        try {
            $user = User::create([
                'name' => trim((string) $request->input('name')),
                'email' => strtolower(trim((string) $request->input('email'))),
                'mobile_number' => $request->filled('mobile_number') ? trim((string) $request->input('mobile_number')) : null,
                'password' => Hash::make((string) $request->input('password')),
                'is_active' => $request->filled('is_active') ? $request->boolean('is_active') : true,
                'address' => $request->filled('address') ? trim((string) $request->input('address')) : null,
            ]);

            $user->assignRole($request->input('role'));

            DB::commit();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'User created successfully.',
                    'user' => $user,
                ], 201);
            }

            return redirect()
                ->route('master.user.index')
                ->with('success', 'User created successfully.');
        } catch (Exception $e) {
            DB::rollBack();
            // real error goes to the log only, user gets a simple message
            Log::error('Failed to create user', ['message' => $e->getMessage()]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create user. Please try again.',
                ], 500);
            }

            return redirect()
                ->back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'Failed to create user. Please try again.');
        }
    }

    /**
     * Display the specified user (returns JSON for view modal or View response).
     */
    public function show(Request $request, string|int $id): JsonResponse|View
    {
        $userId = $this->resolveUserId($id);
        $user = User::withTrashed()
            ->with(['roles', 'creator', 'updater', 'passwordUpdater'])
            ->findOrFail($userId);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'mobile_number' => $user->mobile_number ?: '-',
                    'address' => $user->address ?: '-',
                    'roles' => $user->roles->pluck('name')->toArray(),
                    'is_active' => (bool) $user->is_active,
                    'status' => $user->trashed() ? 'Deleted' : ($user->is_active ? 'Active' : 'Inactive'),
                    'created_at' => $user->created_at ? $user->created_at->format('d M Y, h:i A') : '-',
                    'updated_at' => $user->updated_at ? $user->updated_at->format('d M Y, h:i A') : '-',
                    'created_by' => $user->creator ? $user->creator->name : '-',
                    'updated_by' => $user->updater ? $user->updater->name : '-',
                    'password_updated_at' => $user->password_updated_at ? $user->password_updated_at->format('d M Y, h:i A') : '-',
                    'password_updated_by' => $user->passwordUpdater ? $user->passwordUpdater->name : '-',
                ],
            ]);
        }

        return view('master.user.create', [
            'user' => $user,
            'roles' => Role::orderBy('name')->get(),
            'isEdit' => true,
            'selectedRole' => $user->roles->first()?->name ?? '',
            'isReadOnly' => true,
        ]);
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(string|int $id): View
    {
        $userId = $this->resolveUserId($id);
        $user = User::with('roles')->findOrFail($userId);
        // Only Admin can change an Admin account
        if ($user->isAdmin() && ! auth()->user()->isAdmin()) {
            abort(403, 'Only Admin can change an Admin account.');
        }
        $roles = Role::orderBy('name')->get();

        // Only Admin can see the Admin role in the dropdown
        if (! auth()->user()->isAdmin()) {
            $roles = $roles->reject(fn ($role) => strcasecmp($role->name, static::ADMIN_ROLE) === 0);
        }
        $isEdit = true;
        $selectedRole = $user->roles->first()?->name ?? '';

        return view('master.user.create', compact('user', 'roles', 'isEdit', 'selectedRole'));
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, string|int $id): RedirectResponse|JsonResponse
    {
        $userId = $this->resolveUserId($id);
        $user = User::with('roles')->findOrFail($userId);
        // Only Admin can change an Admin account
        if ($user->isAdmin() && ! auth()->user()->isAdmin()) {
            abort(403, 'Only Admin can change an Admin account.');
        }
        $isTargetAdmin = $user->isAdmin();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'mobile_number' => [
                'nullable',
                'string',
                'regex:'.static::MOBILE_NUMBER_REGEX,
            ],
            'is_active' => ['nullable', 'boolean'],
            'address' => ['nullable', 'string', 'max:500'],
        ];

        // Non-admin users require role validation
        if (! $isTargetAdmin) {
            $rules['role'] = ['required', 'string', 'exists:roles,name'];
        }

        if ($request->filled('password')) {
            $rules['password'] = [
                'required',
                'string',
                'confirmed',
                new ConfiguredPasswordRule,
            ];
        }

        $request->validate($rules, [
            'email.unique' => 'This email address is already registered.',
            'mobile_number.regex' => 'Please enter a valid mobile number: 8 to 15 digits, with the country code (for example +14155552671).',
            'role.required' => 'Please select a role.',
            'role.exists' => 'The selected role is invalid.',
            'is_active.boolean' => 'The active status must be Active or Inactive.',
        ]);

        // Only Admin can give the Admin role
        if (! auth()->user()->isAdmin() && strcasecmp((string) $request->input('role'), static::ADMIN_ROLE) === 0) {
            throw ValidationException::withMessages(['role' => 'Only Admin can assign the Admin role.']);
        }

        DB::beginTransaction();

        try {
            $user->name = trim((string) $request->input('name'));
            $user->email = strtolower(trim((string) $request->input('email')));
            $user->mobile_number = $request->filled('mobile_number') ? trim((string) $request->input('mobile_number')) : null;
            $user->address = $request->filled('address') ? trim((string) $request->input('address')) : null;

            if (! $isTargetAdmin && $request->has('is_active')) {
                $user->is_active = $request->boolean('is_active');
            }

            if ($request->filled('password')) {
                $user->password = Hash::make((string) $request->input('password'));
            }

            $user->save();

            // Only sync roles for non-admin users (preserve Admin role)
            if (! $isTargetAdmin && $request->filled('role')) {
                $user->syncRoles([$request->input('role')]);
            }

            DB::commit();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'User updated successfully.',
                    'user' => $user,
                ]);
            }

            return redirect()
                ->route('master.user.index')
                ->with('success', 'User updated successfully.');
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Failed to update user', ['message' => $e->getMessage()]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update user. Please try again.',
                ], 500);
            }

            return redirect()
                ->back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'Failed to update user. Please try again.');
        }
    }

    /**
     * Remove the specified user from storage (Soft Delete).
     */
    public function destroy(Request $request, string|int $id): RedirectResponse|JsonResponse
    {
        $userId = $this->resolveUserId($id);
        $user = User::findOrFail($userId);

        if (auth()->check() && (int) auth()->id() === (int) $user->id) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You cannot delete your own account.',
                ], 422);
            }

            return redirect()->back()->with('error', 'You cannot delete your own account.');
        }

        // Admin accounts can never be deleted (the list also hides their Delete button)
        if ($user->isAdmin()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin users cannot be deleted.',
                ], 403);
            }

            abort(403, 'Admin users cannot be deleted.');
        }

        $user->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'User deleted successfully.',
            ]);
        }

        return redirect()
            ->route('master.user.index')
            ->with('success', 'User deleted successfully.');
    }

    /**
     * Change a user's password (Administrator action via sidebar).
     */
    public function changePassword(Request $request, string|int $id): JsonResponse
    {
        $userId = $this->resolveUserId($id);
        $user = User::findOrFail($userId);

        // Only Admin can change an Admin's password
        if ($user->isAdmin() && ! auth()->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Only Admin can change an Admin password.',
            ], 403);
        }

        $request->validate([
            'password' => PasswordRule::getValidationRules(true),
        ], [
            'password.required' => 'The new password field is required.',
            'password.confirmed' => 'The password confirmation does not match.',
        ]);

        DB::beginTransaction();

        try {
            $user->password = Hash::make((string) $request->input('password'));
            $user->password_updated_at = now();
            $user->password_updated_id = auth()->id();
            $user->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Password for user "'.$user->name.'" updated successfully.',
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Failed to update password', ['message' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update password. Please try again.',
            ], 500);
        }
    }

    /**
     * Toggle a user's active/inactive status.
     */
    public function toggleStatus(Request $request, string|int $id): JsonResponse
    {
        $userId = $this->resolveUserId($id);
        $user = User::findOrFail($userId);

        if (! auth()->user()?->can('user-edit')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action.',
            ], 403);
        }

        // Admin role restriction: Admin users cannot be activated or deactivated
        if ($user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Admin users cannot be activated or deactivated.',
            ], 403);
        }

        // 'boolean' accepts true/false, 1/0 and '1'/'0'
        $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $newStatus = $request->boolean('is_active');
        $user->is_active = $newStatus;
        $user->updated_id = auth()->id();
        $user->save();

        return response()->json([
            'success' => true,
            'message' => $newStatus
                ? 'User "'.$user->name.'" activated successfully.'
                : 'User "'.$user->name.'" deactivated successfully.',
            'is_active' => $newStatus,
            'status_label' => $newStatus ? 'Active' : 'Inactive',
            'user_id' => $user->id,
        ]);
    }

    /**
     * Resolve string or encrypted ID to integer user ID.
     */
    protected function resolveUserId(string|int $id): int
    {
        // only encrypted IDs are accepted: a plain number gives 404
        try {
            return (int) Crypt::decrypt($id);
        } catch (DecryptException) {
            abort(404, 'Invalid user identifier.');
        }
    }
}
