<?php

namespace App\Http\Controllers\UserManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserManagement\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/** Logins. Users are never deleted: deactivating archives them and activating brings them back. */
class UserController extends Controller
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public function __construct()
    {
        $this->middleware('permission:user-list|user-create|user-edit|user-delete', ['only' => ['index']]);
        $this->middleware('permission:user-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:user-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:user-delete', ['only' => ['toggleStatus']]);
    }

    public function index(Request $request): View
    {
        $searchText = trim((string) $request->query('search', ''));
        $statusFilter = (string) $request->query('status', '');
        $roleFilter = (string) $request->query('role', '');

        $users = User::withTrashed()
            ->with('roles')
            ->when($searchText !== '', fn ($userQuery) => $userQuery->search($searchText))
            ->when($statusFilter === self::STATUS_ACTIVE, fn ($userQuery) => $userQuery->whereNull('deleted_at'))
            ->when($statusFilter === self::STATUS_INACTIVE, fn ($userQuery) => $userQuery->whereNotNull('deleted_at'))
            ->when($roleFilter !== '', fn ($userQuery) => $userQuery->role($roleFilter))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'roleNames' => $this->roleNames(),
            'searchText' => $searchText,
            'statusFilter' => $statusFilter,
            'roleFilter' => $roleFilter,
        ]);
    }

    public function create(): View
    {
        return view('users.create', [
            'user' => new User,
            'roleNames' => $this->roleNames(),
            'selectedRoleNames' => [],
            'isEditingSelf' => false,
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);
            $user->syncRoles($validated['roles']);

            return $user;
        });

        return redirect()->route('users.index')->with('success', "User \"{$user->name}\" created.");
    }

    public function edit(User $user): View
    {
        return view('users.edit', [
            'user' => $user,
            'roleNames' => $this->roleNames(),
            'selectedRoleNames' => $user->getRoleNames()->all(),
            'isEditingSelf' => $user->is(auth()->user()),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $isEditingSelf = $user->is($request->user());

        DB::transaction(function () use ($user, $validated, $isEditingSelf) {
            $user->fill([
                'name' => $validated['name'],
                'email' => $validated['email'],
            ]);

            if (filled($validated['password'] ?? null)) {
                $user->password = $validated['password'];
            }

            $user->save();

            // Your own roles can't be changed here, so you can't lock yourself out.
            if (! $isEditingSelf) {
                $user->syncRoles($validated['roles']);
            }
        });

        return redirect()->route('users.index')->with('success', "User \"{$user->name}\" updated.");
    }

    /** Deactivates an active user or activates a deactivated one. */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        if ($user->trashed()) {
            $user->restore();

            return back()->with('success', "User \"{$user->name}\" activated.");
        }

        $user->delete();

        return back()->with('success', "User \"{$user->name}\" deactivated. They can no longer log in.");
    }

    /** @return array<int, string> */
    private function roleNames(): array
    {
        return Role::orderBy('name')->pluck('name')->all();
    }
}
