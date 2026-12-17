<?php

namespace Tests\Feature\UserManagement;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\DatabaseTestCase;

class UserTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions;

    private function validPayload(array $overrides = []): array
    {
        Role::findOrCreate('CWD', 'web');

        return array_merge([
            'name' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'roles' => ['CWD'],
        ], $overrides);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('users.index'))->assertRedirect(route('login'));
    }

    public function test_users_without_permission_are_forbidden(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('users.create'))->assertForbidden();
    }

    public function test_the_list_shows_deactivated_users_and_filters(): void
    {
        $this->actingAsUserWithPermissions(['user-list']);
        $cwdRole = Role::findOrCreate('CWD', 'web');
        $activeUser = User::factory()->create(['name' => 'Active Person']);
        $activeUser->assignRole($cwdRole);
        User::factory()->create(['name' => 'Gone Person'])->delete();

        $this->get(route('users.index'))->assertOk()->assertSee('Active Person')->assertSee('Gone Person');
        $this->get(route('users.index', ['status' => 'inactive']))->assertSee('Gone Person')->assertDontSee('Active Person');
        $this->get(route('users.index', ['status' => 'active']))->assertSee('Active Person')->assertDontSee('Gone Person');
        $this->get(route('users.index', ['role' => 'CWD']))->assertSee('Active Person')->assertDontSee('Gone Person');
        $this->get(route('users.index', ['search' => 'Gone']))->assertSee('Gone Person')->assertDontSee('Active Person');
    }

    public function test_a_user_can_be_created_with_a_role(): void
    {
        $this->actingAsUserWithPermissions(['user-create']);

        $this->post(route('userStore'), $this->validPayload())->assertRedirect(route('users.index'));

        $createdUser = User::where('email', 'juan@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('secret123', $createdUser->password));
        $this->assertSame(['CWD'], $createdUser->getRoleNames()->all());
    }

    public function test_create_rejects_bad_input(): void
    {
        $this->actingAsUserWithPermissions(['user-create']);
        User::factory()->create(['email' => 'taken@example.com'])->delete();

        $this->post(route('userStore'), $this->validPayload([
            'email' => 'taken@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
            'roles' => ['No Such Role'],
        ]))->assertSessionHasErrors(['email', 'password', 'roles.0']);

        $this->post(route('userStore'), $this->validPayload(['roles' => []]))->assertSessionHasErrors('roles');
        $this->post(route('userStore'), $this->validPayload(['password_confirmation' => 'different1']))->assertSessionHasErrors('password');
    }

    public function test_editing_keeps_the_password_when_left_blank_and_changes_roles(): void
    {
        $this->actingAsUserWithPermissions(['user-edit']);
        Role::findOrCreate('TSD', 'web');
        $editedUser = User::factory()->create(['password' => 'original123']);
        $editedUser->assignRole(Role::findOrCreate('CWD', 'web'));

        $this->put(route('userUpdate', $editedUser), $this->validPayload([
            'email' => $editedUser->email,
            'password' => '',
            'password_confirmation' => '',
            'roles' => ['TSD'],
        ]))->assertRedirect(route('users.index'));

        $editedUser->refresh();
        $this->assertSame('Juan Dela Cruz', $editedUser->name);
        $this->assertTrue(Hash::check('original123', $editedUser->password));
        $this->assertSame(['TSD'], $editedUser->getRoleNames()->all());
    }

    public function test_editing_can_set_a_new_password(): void
    {
        $this->actingAsUserWithPermissions(['user-edit']);
        $editedUser = User::factory()->create();

        $this->put(route('userUpdate', $editedUser), $this->validPayload([
            'email' => $editedUser->email,
            'password' => 'brandnew123',
            'password_confirmation' => 'brandnew123',
        ]))->assertRedirect(route('users.index'));

        $this->assertTrue(Hash::check('brandnew123', $editedUser->fresh()->password));
    }

    public function test_you_cannot_change_your_own_roles(): void
    {
        $currentUser = $this->actingAsUserWithPermissions(['user-edit']);
        $currentUser->assignRole(Role::findOrCreate('CWD', 'web'));
        Role::findOrCreate('TSD', 'web');

        $this->get(route('users.edit', $currentUser))->assertOk()->assertSee('You cannot change your own roles');

        $this->put(route('userUpdate', $currentUser), [
            'name' => 'New Name',
            'email' => $currentUser->email,
            'roles' => ['TSD'],
        ])->assertRedirect(route('users.index'));

        $currentUser->refresh();
        $this->assertSame('New Name', $currentUser->name);
        $this->assertSame(['CWD'], $currentUser->getRoleNames()->all());
    }

    public function test_a_deactivated_user_can_be_opened_and_edited(): void
    {
        $this->actingAsUserWithPermissions(['user-edit']);
        $deactivatedUser = User::factory()->create();
        $deactivatedUser->delete();

        $this->get(route('users.edit', $deactivatedUser))->assertOk()->assertSee('Deactivated');

        $this->put(route('userUpdate', $deactivatedUser), $this->validPayload(['email' => 'moved@example.com']))
            ->assertRedirect(route('users.index'));

        $this->assertSame('moved@example.com', User::withTrashed()->find($deactivatedUser->id)->email);
    }

    public function test_changing_status_needs_the_user_delete_permission(): void
    {
        $this->actingAsUserWithPermissions(['user-list', 'user-edit']);
        $otherUser = User::factory()->create();

        $this->post(route('users.toggleStatus', $otherUser))->assertForbidden();
        $this->assertFalse($otherUser->fresh()->trashed());
    }

    public function test_a_user_can_be_deactivated_and_activated_again(): void
    {
        $this->actingAsUserWithPermissions(['user-list', 'user-delete']);
        $otherUser = User::factory()->create();

        $this->from(route('users.index'))->post(route('users.toggleStatus', $otherUser))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');
        $this->assertTrue(User::withTrashed()->find($otherUser->id)->trashed());

        $this->from(route('users.index'))->post(route('users.toggleStatus', $otherUser))->assertSessionHas('success');
        $this->assertFalse(User::withTrashed()->find($otherUser->id)->trashed());
    }

    public function test_you_cannot_deactivate_yourself(): void
    {
        $currentUser = $this->actingAsUserWithPermissions(['user-delete']);

        $this->from(route('users.index'))->post(route('users.toggleStatus', $currentUser))->assertSessionHas('error');
        $this->assertFalse($currentUser->fresh()->trashed());
    }

    public function test_the_old_archive_route_is_gone(): void
    {
        $this->actingAsUserWithPermissions(['user-delete']);
        $otherUser = User::factory()->create();

        $this->delete('/users/'.$otherUser->id)->assertNotFound();
        $this->assertFalse($otherUser->fresh()->trashed());
    }

    public function test_password_hashes_are_not_kept_in_the_audit_trail(): void
    {
        $this->assertContains('password', (new User)->getAuditExclude());
    }

    public function test_the_management_menu_follows_permissions_not_the_admin_role(): void
    {
        $this->actingAsUserWithPermissions(['user-list']);
        $this->get(route('users.index'))->assertSee('navbarManagementDropdown')->assertSee(route('users.index'))->assertDontSee(route('roles.index'));

        $this->actingAsUserWithPermissions([]);
        $this->get(route('changePasswordForm'))->assertOk()->assertDontSee('navbarManagementDropdown');
    }
}
