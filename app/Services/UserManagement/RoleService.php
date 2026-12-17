<?php

namespace App\Services\UserManagement;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Role rules: the Admin role keeps its name and always has every permission, and a role can only
 * be deleted when no user (active or deactivated) has it.
 */
class RoleService
{
    public const ADMIN_ROLE_NAME = 'Admin';

    public static function isAdminRole(Role $role): bool
    {
        return $role->name === self::ADMIN_ROLE_NAME;
    }

    /** @param  array<int, int|string>  $permissionIds */
    public function create(string $roleName, array $permissionIds): Role
    {
        return DB::transaction(function () use ($roleName, $permissionIds) {
            $role = Role::create(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($this->permissionsById($permissionIds));

            return $role;
        });
    }

    /** @param  array{name?: string, permission?: array<int, int|string>}  $validated */
    public function update(Role $role, array $validated): void
    {
        DB::transaction(function () use ($role, $validated) {
            if (self::isAdminRole($role)) {
                $role->syncPermissions(Permission::all());

                return;
            }

            $role->update(['name' => $validated['name']]);
            $role->syncPermissions($this->permissionsById($validated['permission']));
        });
    }

    /** Why the role can't be deleted, or null when it can. */
    public function deletionBlockReason(Role $role): ?string
    {
        if (self::isAdminRole($role)) {
            return 'The Admin role cannot be deleted.';
        }

        $userCount = $this->userCount($role);

        if ($userCount > 0) {
            return "The role \"{$role->name}\" cannot be deleted because {$userCount} ".Str::plural('user', $userCount).' still '.($userCount === 1 ? 'has' : 'have').' it (deactivated users included).';
        }

        return null;
    }

    /** Deletes a role that passed deletionBlockReason(). */
    public function delete(Role $role): void
    {
        DB::transaction(function () use ($role) {
            $role->permissions()->detach();
            $role->delete();
        });
    }

    /** Users with the role, deactivated ones included. */
    public function userCount(Role $role): int
    {
        return $role->users()->withTrashed()->count();
    }

    /**
     * Permissions grouped by module: "lifeline-create" goes under "lifeline".
     *
     * @return Collection<string, Collection<int, Permission>>
     */
    public function permissionsByModule(): Collection
    {
        return Permission::orderBy('name')->get()
            ->groupBy(fn (Permission $permission) => Str::contains($permission->name, '-') ? Str::beforeLast($permission->name, '-') : $permission->name)
            ->sortKeys();
    }

    /** @param  array<int, int|string>  $permissionIds */
    private function permissionsById(array $permissionIds): Collection
    {
        return Permission::whereIn('id', array_map('intval', $permissionIds))->get();
    }
}
