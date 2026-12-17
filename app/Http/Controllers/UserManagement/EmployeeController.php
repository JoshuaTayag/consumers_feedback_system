<?php

namespace App\Http\Controllers\UserManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserManagement\EmployeeRequest;
use App\Models\Employee;
use App\Models\User;
use App\Services\UserManagement\EmployeeSignatureStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Employee details (name, position, signature) of a login, printed on the MRF and change meter documents. */
class EmployeeController extends Controller
{
    public function __construct(private readonly EmployeeSignatureStorage $signatureStorage)
    {
        $this->middleware('permission:employee-list|employee-create|employee-edit|employee-delete', ['only' => ['index', 'signature']]);
        $this->middleware('permission:employee-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:employee-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:employee-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request): View
    {
        $searchText = trim((string) $request->query('search', ''));

        $employees = Employee::with('user')
            ->when($searchText !== '', fn ($employeeQuery) => $employeeQuery->search($searchText))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        return view('employee.index', compact('employees', 'searchText'));
    }

    public function create(): View
    {
        $employee = new Employee;

        return view('employee.create', [
            'employee' => $employee,
            'userOptions' => $this->userOptions($employee),
        ]);
    }

    public function store(EmployeeRequest $request): RedirectResponse
    {
        $employeeAttributes = Arr::except($request->validated(), 'signature_path');
        $employeeAttributes['signature_path'] = $this->signatureStorage->store($request->file('signature_path'));

        $employee = Employee::create($employeeAttributes);

        return redirect()->route('employee.index')->with('success', "Employee \"{$employee->full_name}\" created.");
    }

    public function edit(Employee $employee): View
    {
        return view('employee.edit', [
            'employee' => $employee,
            'userOptions' => $this->userOptions($employee),
        ]);
    }

    public function update(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $employeeAttributes = Arr::except($request->validated(), 'signature_path');
        $previousSignaturePath = $employee->signature_path;

        if ($request->hasFile('signature_path')) {
            $employeeAttributes['signature_path'] = $this->signatureStorage->store($request->file('signature_path'));
        }

        $employee->update($employeeAttributes);

        if ($employee->signature_path !== $previousSignaturePath) {
            $this->signatureStorage->delete($previousSignaturePath);
        }

        return redirect()->route('employee.index')->with('success', "Employee \"{$employee->full_name}\" updated.");
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->delete();
        $this->signatureStorage->delete($employee->signature_path);

        return redirect()->route('employee.index')->with('success', "Employee \"{$employee->full_name}\" deleted.");
    }

    /** Shows the signature image to logged-in users with an employee permission. */
    public function signature(Employee $employee): BinaryFileResponse
    {
        $absolutePath = $employee->signatureFilePath();

        abort_if($absolutePath === null, 404, 'The signature image was not found.');

        return response()->file($absolutePath, ['Cache-Control' => 'private, max-age=300']);
    }

    /**
     * Active logins that are not linked to another employee, plus the employee's own login.
     *
     * @return array<int, string>
     */
    private function userOptions(Employee $employee): array
    {
        $linkedUserIds = Employee::query()
            ->when($employee->exists, fn ($employeeQuery) => $employeeQuery->whereKeyNot($employee->getKey()))
            ->pluck('user_id')
            ->map(fn ($userId) => (int) $userId)
            ->all();

        return User::withTrashed()
            ->where(fn ($userQuery) => $userQuery
                ->whereNull('deleted_at')
                ->when($employee->exists, fn ($ownUserQuery) => $ownUserQuery->orWhere('id', $employee->user_id)))
            ->whereNotIn('id', $linkedUserIds)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'deleted_at'])
            ->mapWithKeys(fn (User $user) => [$user->id => "{$user->name} ({$user->email})".($user->trashed() ? ' — deactivated' : '')])
            ->all();
    }
}
