<?php

namespace Tests\Concerns;

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

trait ActsAsUserWithPermissions
{
    /**
     * Log in as a new user that has exactly the given permissions.
     *
     * @param  array<int, string>  $permissionNames
     */
    protected function actingAsUserWithPermissions(array $permissionNames = []): User
    {
        foreach ($permissionNames as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create();
        $user->givePermissionTo($permissionNames);

        $this->actingAs($user);

        return $user;
    }
}
