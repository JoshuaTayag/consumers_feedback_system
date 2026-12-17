<?php

namespace App\Http\Controllers\Lifeline;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lifeline\LifelineRequest;
use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\District;
use App\Models\DataManagement\Municipality;
use App\Models\Lifeline;
use App\Services\Lifeline\LifelineApprovalService;
use App\Services\Lifeline\LifelineControlNumberGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LifelineController extends Controller
{
    public const LIST_PERMISSIONS = 'permission:lifeline-list|lifeline-create|lifeline-edit|lifeline-delete|lifeline-approve';

    public function __construct(
        private readonly LifelineControlNumberGenerator $lifelineControlNumberGenerator,
        private readonly LifelineApprovalService $lifelineApprovalService,
    ) {
        $this->middleware(self::LIST_PERMISSIONS, ['only' => ['index']]);
        $this->middleware('permission:lifeline-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:lifeline-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:lifeline-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request): View
    {
        $searchText = trim((string) $request->query('search', ''));
        $statusFilter = (string) $request->query('status', '');
        $typeFilter = (string) $request->query('type', '');
        $validityFilter = (string) $request->query('validity', '');

        $lifelines = Lifeline::query()
            ->with(['municipality', 'barangay'])
            ->when($searchText !== '', function ($query) use ($searchText) {
                $query->where(function ($searchQuery) use ($searchText) {
                    $searchQuery->where('control_no', 'LIKE', "%{$searchText}%")
                        ->orWhere('first_name', 'LIKE', "%{$searchText}%")
                        ->orWhere('last_name', 'LIKE', "%{$searchText}%")
                        ->orWhere('account_no', 'LIKE', "%{$searchText}%");
                });
            })
            ->when($statusFilter !== '' && array_key_exists((int) $statusFilter, Lifeline::STATUS_LABELS), fn ($query) => $query->where('application_status', (int) $statusFilter))
            ->when($typeFilter === Lifeline::TYPE_FOUR_PS, fn ($query) => $query->whereNotNull('pppp_id')->where('pppp_id', '<>', ''))
            ->when($typeFilter === Lifeline::TYPE_NON_FOUR_PS, fn ($query) => $query->where(fn ($typeQuery) => $typeQuery->whereNull('pppp_id')->orWhere('pppp_id', '')))
            ->when(array_key_exists($validityFilter, Lifeline::VALIDITY_FILTER_LABELS), fn ($query) => $query->withValidity($validityFilter))
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('lifeline.index', [
            'lifelines' => $lifelines,
            'searchText' => $searchText,
            'statusFilter' => $statusFilter,
            'typeFilter' => $typeFilter,
            'validityFilter' => $validityFilter,
            'pendingCount' => Lifeline::pending()->count(),
            'isApprovalWindowOpen' => $this->lifelineApprovalService->isWindowOpen(),
            'approvalWindowDescription' => $this->lifelineApprovalService->windowDescription(),
        ]);
    }

    public function create(): View
    {
        return view('lifeline.create', $this->formOptions(new Lifeline()));
    }

    public function store(LifelineRequest $request): RedirectResponse
    {
        $lifeline = DB::transaction(fn () => Lifeline::create($request->applicationAttributes() + [
            'control_no' => $this->lifelineControlNumberGenerator->next(now()),
            'application_status' => Lifeline::STATUS_PENDING,
        ]));

        return redirect()->route('lifeline.index')->withSuccess("Lifeline application {$lifeline->control_no} successfully created!");
    }

    public function edit(Lifeline $lifeline): View|RedirectResponse
    {
        if (! $lifeline->isPending()) {
            return redirect()->route('lifeline.index')->withError('Only pending lifeline applications can be edited.');
        }

        return view('lifeline.edit', $this->formOptions($lifeline));
    }

    public function update(LifelineRequest $request, Lifeline $lifeline): RedirectResponse
    {
        if (! $lifeline->isPending()) {
            return redirect()->route('lifeline.index')->withError('Only pending lifeline applications can be edited.');
        }

        $lifeline->update($request->applicationAttributes());

        return redirect()->route('lifeline.index')->withSuccess('Record Successfully Updated!');
    }

    /** Pending and un-tagged applications can be deleted; approved ones must be un-tagged first. */
    public function destroy(Lifeline $lifeline): RedirectResponse
    {
        if ($lifeline->isApproved()) {
            return redirect()->route('lifeline.index')->withError('Approved lifelines cannot be deleted. Un-tag it first.');
        }

        $lifeline->delete();

        return redirect()->route('lifeline.index')->withSuccess('Record Successfully deleted!');
    }

    /** Dropdown lists for the form, with the saved (or re-submitted) address already loaded. */
    private function formOptions(Lifeline $lifeline): array
    {
        $selectedDistrictId = old('district', $lifeline->district_id);
        $selectedMunicipalityId = old('municipality', $lifeline->municipality_id);
        $selectedAccountNumber = old('electric_service_details', $lifeline->account_no);

        return [
            'lifeline' => $lifeline,
            'districts' => District::orderBy('district_name')->get(),
            'municipalities' => $selectedDistrictId ? Municipality::where('district_id', $selectedDistrictId)->orderBy('municipality_name')->get() : collect(),
            'barangays' => $selectedMunicipalityId ? Barangay::where('municipality_id', $selectedMunicipalityId)->orderBy('barangay_name')->get() : collect(),
            'selectedAccount' => $selectedAccountNumber ? $this->billingAccount($selectedAccountNumber) : null,
        ];
    }

    /** The account shown in the "Electric Service Account" box, read from Billing. */
    private function billingAccount(string $accountNumber): object
    {
        $billingAccount = rescue(fn () => DB::connection('sqlSrvBilling')
            ->table('Consumers Table')
            ->where('Accnt No', $accountNumber)
            ->select('Accnt No as id', 'Name', 'Address')
            ->first(), null, false);

        return $billingAccount ?? (object) ['id' => $accountNumber, 'Name' => '', 'Address' => ''];
    }
}
