<?php

namespace Tests\Feature;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\UserResource;
use App\Filament\Widgets\AdminOverviewWidget;
use App\Filament\Widgets\RecentPapersWidget;
use App\Filament\Widgets\RecentUsersWidget;
use App\Models\Role;
use App\Models\User;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Database\Seeders\ShieldPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class FilamentShieldRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_is_a_shield_super_admin_and_can_manage_roles(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->assertTrue($admin->hasRole('admin'));
        $this->assertTrue(Gate::forUser($admin)->allows('manage-anything'));
        $this->assertTrue($admin->canAccessPanel(Filament::getPanel('admin')));
        $this->assertFalse($admin->canAccessPanel(Filament::getPanel('reviewer')));

        $roleResources = collect(Filament::getPanel('admin')->getResources())
            ->filter(fn (string $resource): bool => str_ends_with($resource, '\\RoleResource'));

        $this->assertSame([RoleResource::class], $roleResources->values()->all());

        $this->actingAs($admin)
            ->get('/admin/shield/roles')
            ->assertOk();
    }

    public function test_legacy_user_roles_are_synchronized_with_shield_roles(): void
    {
        foreach (['author', 'reviewer'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->assertTrue($user->hasRole($role));
        }
    }

    public function test_shield_super_admin_is_configured_as_admin_role(): void
    {
        $this->assertTrue(config('filament-shield.super_admin.enabled'));
        $this->assertSame('admin', config('filament-shield.super_admin.name'));
        $this->assertTrue(config('filament-shield.super_admin.define_via_gate'));
    }

    public function test_shield_permissions_are_seeded_for_the_role_editor(): void
    {
        $this->seed(ShieldPermissionsSeeder::class);

        $this->assertGreaterThan(
            0,
            DB::table('permissions')->where('guard_name', 'web')->count(),
        );
    }

    public function test_admin_can_create_and_edit_a_custom_shield_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(CreateRole::class)
            ->fillForm([
                'name' => 'custom_author',
                'guard_name' => 'web',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $role = Role::findByName('custom_author');

        Livewire::actingAs($admin)
            ->test(EditRole::class, ['record' => $role->getRouteKey()])
            ->fillForm([
                'name' => 'custom_author',
                'guard_name' => 'web',
            ])
            ->call('save')
            ->assertHasNoFormErrors();
    }

    public function test_custom_shield_role_uses_admin_panel_without_super_admin_access(): void
    {
        $role = Role::create([
            'name' => 'custom_author',
            'guard_name' => 'web',
            'panel' => 'author',
        ]);
        $this->assertSame('author', $role->refresh()->panel);

        $user = User::factory()->create([
            'email' => 'custom-author@example.com',
            'password' => Hash::make('password123'),
            'role' => 'custom_author',
        ]);

        $user->assignRole('author');
        $this->assertTrue($user->canAccessPanel(Filament::getPanel('author')));
        $user->removeRole('author');

        $this->assertSame('author', $user->roles()->firstOrFail()->panel);
        $this->assertTrue($user->canAccessPanel(Filament::getPanel('admin')));
        $this->assertFalse($user->canAccessPanel(Filament::getPanel('author')));
        $this->assertFalse($user->canAccessPanel(Filament::getPanel('reviewer')));
        $this->assertFalse($user->isAdmin());
        $this->assertFalse(Gate::forUser($user)->allows('manage-anything'));

        $this->from('/login')
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password123',
            ])
            ->assertRedirect('/admin');

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk();

        $this->assertFalse(AdminOverviewWidget::canView());
        $this->assertFalse(RecentPapersWidget::canView());
        $this->assertFalse(RecentUsersWidget::canView());

        $this->get('/admin/shield/roles')
            ->assertForbidden();
        $this->get('/admin/users')
            ->assertForbidden();

        $viewAnyPermission = FilamentShield::getResourcePolicyActionsWithPermissions(RoleResource::class)['viewAny'];
        $role->givePermissionTo(Permission::findOrCreate($viewAnyPermission, 'web'));

        $this->get('/admin/shield/roles')
            ->assertOk();

        $updateRolePermission = FilamentShield::getResourcePolicyActionsWithPermissions(RoleResource::class)['update'];
        $role->givePermissionTo(Permission::findOrCreate($updateRolePermission, 'web'));

        $adminRole = Role::findByName('admin');
        $this->get("/admin/shield/roles/{$adminRole->getKey()}/edit")
            ->assertForbidden();

        $userViewPermission = FilamentShield::getResourcePolicyActionsWithPermissions(UserResource::class)['viewAny'];
        $role->givePermissionTo(Permission::findOrCreate($userViewPermission, 'web'));

        $this->get('/admin/users')
            ->assertOk();
    }
}
