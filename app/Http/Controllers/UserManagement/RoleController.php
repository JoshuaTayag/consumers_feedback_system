<?php

namespace App\Http\Controllers\UserManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserManagement\RoleRequest;
use App\Services\UserManagement\RoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct(private readonly RoleService $roleService)
    {
        $this->middleware('permission:role-list|role-create|role-edit|role-delete', ['only' => ['index']]);
        $this->middleware('permission:role-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:role-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:role-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request): View
    {
        $searchText = trim((string) $request->query('search', ''));

        $roles = Role::query()
            ->withCount(['permissions', 'users' => fn ($userQuery) => $userQuery->withTrashed()])
            ->when($searchText !== '', fn ($roleQuery) => $roleQuery->where('name', 'like', "%{$searchText}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('auth.roles.index', compact('roles', 'searchText'));
    }

    public function create(): View
    {
        return view('auth.roles.create', [
            'role' => new Role,
            'permissionsByModule' => $this->roleService->permissionsByModule(),
            'selectedPermissionIds' => [],
        ]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $role = $this->roleService->create($validated['name'], $validated['permission']);

        return redirect()->route('roles.index')->with('success', "Role \"{$role->name}\" created.");
    }

    public function edit(Role $role): View
    {
        $isAdminRole = RoleService::isAdminRole($role);
        $permissionsByModule = $this->roleService->permissionsByModule();

        return view('auth.roles.edit', [
            'role' => $role,
            'isAdminRole' => $isAdminRole,
            'permissionsByModule' => $permissionsByModule,
            'selectedPermissionIds' => $isAdminRole
                ? $permissionsByModule->flatten()->pluck('id')->all()
                : $role->permissions()->pluck('id')->all(),
        ]);
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $this->roleService->update($role, $request->validated());

        $message = RoleService::isAdminRole($role)
            ? 'The Admin role now has every permission.'
            : "Role \"{$role->name}\" updated.";

        return redirect()->route('roles.index')->with('success', $message);
    }

    public function destroy(Role $role): RedirectResponse
    {
        $deletionBlockReason = $this->roleService->deletionBlockReason($role);

        if ($deletionBlockReason !== null) {
            return redirect()->route('roles.index')->with('error', $deletionBlockReason);
        }

        $this->roleService->delete($role);

        return redirect()->route('roles.index')->with('success', "Role \"{$role->name}\" deleted.");
    }
}
