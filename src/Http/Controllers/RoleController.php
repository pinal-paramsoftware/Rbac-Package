<?php

namespace Parth\LaravelRbacSuite\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

// Manages roles and permission assignments
class RoleController extends Controller
{
    // List all roles with permissions
    public function index()
    {
        $roles = Role::with('permissions')->get();

        return view('roles.index', compact('roles'));
    }

    // Show role creation form with permissions grouped by module
    public function create()
    {
        $permissions = Permission::orderBy('name')->get()
            ->groupBy(function ($perm) {
                return explode('-', $perm->name)[0];
            });

        $operations = Permission::all()->map(function ($perm) {
            $parts = explode('-', $perm->name);

            return array_pop($parts);
        })->unique()->sort()->values();

        return view('roles.create', compact('permissions', 'operations'));
    }

    // Create new role with selected permissions
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:roles,name',
            'permissions' => 'required|array',
        ], [
            'name.required' => 'The role name field is required.',
            'name.unique' => 'The role name has already been taken.',
            'permissions.required' => 'At least one permission must be selected.',
            'permissions.array' => 'The permissions must be an array.',
        ]);

        if ($this->isAdminRoleName((string) $request->name)) {
            return $this->rejectRoleChange($request, 'The Admin role name is reserved.', 422);
        }

        if ($message = $this->permissionsBeyondOwnRights($request->user(), $request->permissions)) {
            return $this->rejectRoleChange($request, $message, 403);
        }

        DB::beginTransaction();

        try {
            $role = Role::create(['name' => trim((string) $request->name)]);
            $role->syncPermissions($request->permissions);

            DB::commit();

            $successMsg = 'Role created successfully.';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $successMsg,
                    'role' => $role,
                ], 201);
            }

            return redirect()->route('roles.index')
                ->with('success', $successMsg);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create role: '.$e->getMessage(), ['exception' => $e]);

            $errorMsg = 'Something went wrong while creating the role.';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                ], 500);
            }

            return redirect()->back()
                ->withInput()
                ->with('error', $errorMsg);
        }
    }

    // Display role with its permissions
    public function show($id)
    {
        $roleId = $this->resolveRoleId($id);
        $role = Role::with('permissions')->findOrFail($roleId);

        return view('roles.show', compact('role'));
    }

    // Show role edit form with permission options
    public function edit($id)
    {
        $roleId = $this->resolveRoleId($id);
        $role = Role::findOrFail($roleId);

        $permissions = Permission::all()->groupBy(function ($perm) {
            return explode('-', $perm->name)[0];
        });

        $operations = Permission::all()->map(function ($perm) {
            $parts = explode('-', $perm->name);

            return array_pop($parts);
        })->unique()->sort()->values();

        $rolePermissions = $role->permissions->pluck('name')->toArray();

        return view('roles.edit', compact(
            'role',
            'permissions',
            'operations',
            'rolePermissions'
        ));
    }

    // Update role name and permissions (protects admin role)
    public function update(Request $request, $id)
    {
        $roleId = $this->resolveRoleId($id);
        $role = Role::findOrFail($roleId);

        $request->validate([
            'name' => 'required|unique:roles,name,'.$role->id,
            'permissions' => 'nullable|array',
        ], [
            'name.required' => 'The role name field is required.',
            'name.unique' => 'The role name has already been taken.',
        ]);

        // Decided from the stored name, before anything is saved
        $isAdminRole = $this->isAdminRoleName($role->name);
        $newName = trim((string) $request->name);

        if ($isAdminRole && ! $request->user()->isAdmin()) {
            return $this->rejectRoleChange($request, 'Only Admin can change the Admin role.', 403);
        }

        if ($isAdminRole && $newName !== $role->name) {
            return $this->rejectRoleChange($request, 'The Admin role cannot be renamed.', 422);
        }

        if (! $isAdminRole && $this->isAdminRoleName($newName)) {
            return $this->rejectRoleChange($request, 'The Admin role name is reserved.', 422);
        }

        if ($message = $this->permissionsBeyondOwnRights($request->user(), $request->permissions)) {
            return $this->rejectRoleChange($request, $message, 403);
        }

        DB::beginTransaction();

        try {
            $role->update([
                'name' => $newName,
            ]);

            $permissions = $request->permissions ?? [];

            // Preserve admin role's core permissions
            if ($isAdminRole) {
                $existingPerms = $role->permissions->pluck('name')->toArray();
                $protectedModules = ['role', 'user', 'permission'];

                foreach ($existingPerms as $perm) {
                    $module = explode('-', $perm)[0];
                    if (in_array($module, $protectedModules)) {
                        if (! in_array($perm, $permissions)) {
                            $permissions[] = $perm;
                        }
                    }
                }
            }

            $role->syncPermissions($permissions);

            DB::commit();

            $successMsg = 'Role updated successfully.';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $successMsg,
                    'role' => $role,
                ]);
            }

            return redirect()
                ->route('roles.index')
                ->with('success', $successMsg);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update role: '.$e->getMessage(), ['exception' => $e]);

            $errorMsg = 'Something went wrong while updating the role.';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                ], 500);
            }

            return redirect()
                ->back()
                ->withInput()
                ->with('error', $errorMsg);
        }
    }

    // Delete role (prevents admin role deletion)
    public function destroy(Request $request, $id)
    {
        $roleId = $this->resolveRoleId($id);
        $role = Role::find($roleId);

        if (! $role) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Role not found.',
                ], 404);
            }

            return redirect()->back()->with('error', 'Role not found.');
        }

        if (strtolower($role->name) === 'admin') {
            $errorMsg = 'Admin role cannot be deleted.';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                ], 403);
            }

            return redirect()->back()
                ->with('error', $errorMsg);
        }

        // Check if any users are currently assigned to this role
        if (method_exists($role, 'users') && $role->users()->count() > 0) {
            $count = $role->users()->count();
            $errorMsg = "Cannot delete role because it is currently assigned to {$count} user(s).";

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                ], 422);
            }

            return redirect()->back()
                ->with('error', $errorMsg);
        }

        try {
            $role->delete();

            $successMsg = 'Role deleted successfully.';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $successMsg,
                ]);
            }

            return redirect()->route('roles.index')
                ->with('success', $successMsg);
        } catch (\Exception $e) {
            Log::error('Failed to delete role: '.$e->getMessage(), ['exception' => $e]);

            $errorMsg = 'Something went wrong while deleting the role.';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                ], 500);
            }

            return redirect()->back()
                ->with('error', $errorMsg);
        }
    }

    /**
     * True when the name is the Admin role's name, in any letter case.
     */
    protected function isAdminRoleName(string $name): bool
    {
        return strcasecmp(trim($name), 'admin') === 0;
    }

    /**
     * A user who is not Admin may only hand out permissions they hold themselves.
     * Returns the error message when the request asks for more, otherwise null.
     *
     * @param  array<int, string>|null  $permissions
     */
    protected function permissionsBeyondOwnRights(User $user, ?array $permissions): ?string
    {
        if ($user->isAdmin() || empty($permissions)) {
            return null;
        }

        $notHeld = collect($permissions)
            ->reject(fn ($permission) => $user->can($permission))
            ->values();

        if ($notHeld->isEmpty()) {
            return null;
        }

        return 'You cannot assign permissions you do not have: '.$notHeld->implode(', ').'.';
    }

    /**
     * Refuse a role change: JSON for AJAX, otherwise back to the form with the error.
     */
    protected function rejectRoleChange(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], $status);
        }

        return redirect()->back()->withInput()->with('error', $message);
    }

    // Resolve encrypted role ID (a plain number gives 404)
    protected function resolveRoleId(string|int $id): int
    {
        try {
            return (int) Crypt::decrypt($id);
        } catch (DecryptException) {
            abort(404, 'Invalid role identifier.');
        }
    }
}
