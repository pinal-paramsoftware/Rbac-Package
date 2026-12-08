<?php

namespace Parth\LaravelRbacSuite\Tests\Feature;

require_once __DIR__.'/../TestCase.php';

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Parth\LaravelRbacSuite\Database\Seeders\RbacSuiteDatabaseSeeder;
use Parth\LaravelRbacSuite\Models\Role;
use Parth\LaravelRbacSuite\Tests\TestCase;

class AdminPanelUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSuiteDatabaseSeeder::class);
    }

    public function test_bundled_layout_renders_default_minia_theme(): void
    {
        $adminUser = $this->createAdminUser();

        $response = $this->actingAs($adminUser)->get(route('roles.index'));

        $response->assertStatus(200);
        $response->assertSee('layout-wrapper', false);
        $response->assertSee('id="page-topbar"', false);
        $response->assertSee('class="vertical-menu"', false);
        $response->assertSee('Roles List');
    }

    public function test_published_host_layout_replaces_bundled_layout(): void
    {
        // Views extend 'layouts.master': the layout in the project's resources/views
        // (where rbac:install copies it) is the one used.
        $hostLayout = resource_path('views/layouts/master.blade.php');
        @mkdir(dirname($hostLayout), 0755, true);
        copy(dirname(__DIR__).'/fixtures/custom-layout.blade.php', $hostLayout);


        $adminUser = $this->createAdminUser();
        $response = $this->actingAs($adminUser)->get(route('roles.index'));

        $response->assertStatus(200);
        $response->assertSee('id="custom-host-layout-shell"', false);
        $response->assertDontSee('layout-wrapper', false);
        $response->assertSee('Roles List');
    }

    public function test_bundled_layout_is_used_when_host_has_no_layout(): void
    {
        $this->assertFileDoesNotExist(resource_path('views/layouts/master.blade.php'));

        $adminUser = $this->createAdminUser();
        $response = $this->actingAs($adminUser)->get(route('roles.index'));

        $response->assertStatus(200);
        $response->assertSee('layout-wrapper', false);
        $response->assertSee('Roles List');
    }

    public function test_sidebar_navigation_is_strictly_permission_aware(): void
    {
        $adminUser = $this->createAdminUser();
        $standardUser = $this->createStandardUser();

        // 1. Admin sees all modules
        $adminResponse = $this->actingAs($adminUser)->get(route('roles.index'));
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('Dashboard');
        $adminResponse->assertSee('Roles');
        $adminResponse->assertSee('Users');
        $adminResponse->assertSee('Permissions');
        $adminResponse->assertSee('Auth Setting');

        // 2. Standard user (only dashboard-view) is blocked from viewing admin modules
        $standardResponse = $this->actingAs($standardUser)->get(route('roles.index'));
        $standardResponse->assertStatus(403);

        // Standard user on a permitted route (e.g. dashboard/home)
        $homeResponse = $this->actingAs($standardUser)->get('/');
        // Sidebar rendered for standard user must NOT contain Roles, Users, Permissions, or Settings
        $homeResponse->assertDontSee('href="'.route('roles.index').'"', false);
        $homeResponse->assertDontSee('href="'.route('permissions.index').'"', false);
        $homeResponse->assertDontSee('href="'.route('auth.settings').'"', false);
    }

    public function test_active_menu_state_on_nested_crud_routes(): void
    {
        $adminUser = $this->createAdminUser();

        // On roles.index
        $indexResponse = $this->actingAs($adminUser)->get(route('roles.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('mm-active', false);
        $indexResponse->assertSee('href="'.route('roles.index').'"', false);

        // On roles.create
        $createResponse = $this->actingAs($adminUser)->get(route('roles.create'));
        $createResponse->assertStatus(200);
        $createResponse->assertSee('mm-active', false);
        $createResponse->assertSee('Create Role');
    }

    protected function createAdminUser()
    {
        $userModel = config('rbac-suite.user_model', 'App\\Models\\User');
        $user = $userModel::firstOrCreate(
            ['email' => 'admin.test@example.com'],
            [
                'name' => 'Admin Tester',
                'password' => Hash::make('Password@123'),
                'is_active' => '1',
            ]
        );

        $adminRole = Role::where('name', 'Admin')->first();
        if ($adminRole && ! $user->hasRole('Admin')) {
            $user->assignRole($adminRole);
        }

        return $user;
    }

    protected function createStandardUser()
    {
        $userModel = config('rbac-suite.user_model', 'App\\Models\\User');
        $user = $userModel::firstOrCreate(
            ['email' => 'standard.test@example.com'],
            [
                'name' => 'Standard Tester',
                'password' => Hash::make('Password@123'),
                'is_active' => '1',
            ]
        );

        $userRole = Role::where('name', 'User')->first();
        if ($userRole && ! $user->hasRole('User')) {
            $user->assignRole($userRole);
        }

        return $user;
    }
}
