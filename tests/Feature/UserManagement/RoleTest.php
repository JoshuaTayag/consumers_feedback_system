<?php

namespace Tests\Feature\UserManagement;

use App\Models\User;
use App\Services\UserManagement\RoleService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\DatabaseTestCase;

class RoleTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions;

    public function test_users_without_permission_are_forbidden(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->get(route('roles.index'))->assertForbidden();
    }

    public function test_the_list_shows_user_counts_and_searches(): void
    {
        $this->actingAsUserWithPermissions(['role-list']);
        $cwdRole = Role::findOrCreate('CWD', 'web');
        User::factory()->create()->assignRole($cwdRole);
        Role::findOrCreate('Unused Role', 'web');

        $this->get(route('roles.index'))->assertOk()->assertSee('CWD')->assertSee('Unused Role');
        $this->get(route('roles.index', ['search' => 'Unused']))->assertSee('Unused Role')->assertDontSee('CWD');
    }

    public function test_a_role_can_be_created_with_permissions(): void
    {
        $this->actingAsUserWithPermissions(['role-create']);
        $lifelineList = Permission::findOrCreate('lifeline-list', 'web');

        $this->get(route('roles.create'))->assertOk()->assertSee('lifeline-list');

        $this->post(route('roles.store'), ['name' => 'Encoder', 'permission' => [$lifelineList->id]])
            ->assertRedirect(route('roles.index'));

        $this->assertTrue(Role::findByName('Encoder', 'web')->hasPermissionTo('lifeline-list'));
    }

    public function test_role_names_must_be_unique_also_when_editing(): void
    {
        $this->actingAsUserWithPermissions(['role-create', 'role-edit']);
        $permission = Permission::findOrCreate('lifeline-list', 'web');
        Role::findOrCreate('CWD', 'web');
        $tsdRole = Role::findOrCreate('TSD', 'web');

        $this->post(route('roles.store'), ['name' => 'CWD', 'permission' => [$permission->id]])->assertSessionHasErrors('name');
        $this->put(route('roles.update', $tsdRole), ['name' => 'CWD', 'permission' => [$permission->id]])->assertSessionHasErrors('name');
        $this->post(route('roles.store'), ['name' => 'Empty Role', 'permission' => []])->assertSessionHasErrors('permission');

        $this->put(route('roles.update', $tsdRole), ['name' => 'TSD', 'permission' => [$permission->id]])->assertSessionHasNoErrors();
    }

    public function test_a_role_can_be_renamed_and_its_permissions_changed(): void
    {
        $this->actingAsUserWithPermissions(['role-edit']);
        $oldPermission = Permission::findOrCreate('lifeline-list', 'web');
        $newPermission = Permission::findOrCreate('meter-list', 'web');
        $role = Role::findOrCreate('CWD', 'web');
        $role->givePermissionTo($oldPermission);

        $this->put(route('roles.update', $role), ['name' => 'CWD Staff', 'permission' => [$newPermission->id]])
            ->assertRedirect(route('roles.index'));

        $role->refresh();
        $this->assertSame('CWD Staff', $role->name);
        $this->assertSame(['meter-list'], $role->permissions->pluck('name')->all());
    }

    public function test_an_unused_role_can_be_deleted(): void
    {
        $this->actingAsUserWithPermissions(['role-delete']);
        $role = Role::findOrCreate('Unused Role', 'web');
        $role->givePermissionTo(Permission::findOrCreate('lifeline-list', 'web'));

        $this->delete(route('roles.destroy', $role))->assertRedirect(route('roles.index'))->assertSessionHas('success');

        $this->assertFalse(Role::where('name', 'Unused Role')->exists());
    }

    public function test_a_role_a_user_has_cannot_be_deleted_even_a_deactivated_user(): void
    {
        $this->actingAsUserWithPermissions(['role-delete']);
        $role = Role::findOrCreate('CWD', 'web');
        $deactivatedUser = User::factory()->create();
        $deactivatedUser->assignRole($role);
        $deactivatedUser->delete();

        $this->delete(route('roles.destroy', $role))->assertSessionHas('error');

        $this->assertTrue(Role::where('name', 'CWD')->exists());
    }

    public function test_the_admin_role_cannot_be_deleted(): void
    {
        $this->actingAsUserWithPermissions(['role-delete']);
        $adminRole = Role::findOrCreate(RoleService::ADMIN_ROLE_NAME, 'web');

        $this->delete(route('roles.destroy', $adminRole))->assertSessionHas('error', 'The Admin role cannot be deleted.');

        $this->assertTrue(Role::where('name', RoleService::ADMIN_ROLE_NAME)->exists());
    }

    public function test_saving_the_admin_role_keeps_its_name_and_gives_every_permission(): void
    {
        $this->actingAsUserWithPermissions(['role-edit']);
        $adminRole = Role::findOrCreate(RoleService::ADMIN_ROLE_NAME, 'web');
        $keptPermission = Permission::findOrCreate('lifeline-list', 'web');
        Permission::findOrCreate('meter-list', 'web');
        $adminRole->givePermissionTo($keptPermission);

        $this->get(route('roles.edit', $adminRole))->assertOk()->assertSee('always has every permission');

        $this->put(route('roles.update', $adminRole), ['name' => 'Renamed', 'permission' => [$keptPermission->id]])
            ->assertRedirect(route('roles.index'));

        $adminRole->refresh();
        $this->assertSame(RoleService::ADMIN_ROLE_NAME, $adminRole->name);
        $this->assertSame(Permission::count(), $adminRole->permissions()->count());
    }

    public function test_the_empty_show_page_is_gone(): void
    {
        $this->actingAsUserWithPermissions(['role-list']);
        $role = Role::findOrCreate('CWD', 'web');

        $this->get('/roles/'.$role->id)->assertStatus(405);
    }
}
