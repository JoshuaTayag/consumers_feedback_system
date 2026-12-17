<?php

namespace App\Http\Controllers\Electrician;

use App\Http\Controllers\Controller;
use App\Http\Requests\Electrician\ElectricianRequest;
use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\District;
use App\Models\DataManagement\Municipality;
use App\Models\Electrician;
use App\Services\Electrician\ElectricianRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ElectricianController extends Controller
{
    public const LIST_PERMISSIONS = 'permission:electrician-list|electrician-create|electrician-edit|electrician-delete';

    public function __construct(private readonly ElectricianRegistrationService $electricianRegistrationService)
    {
        $this->middleware(self::LIST_PERMISSIONS, ['only' => ['index', 'complaints']]);
        $this->middleware('permission:electrician-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:electrician-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:electrician-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request): View
    {
        $searchText = trim((string) $request->query('search', ''));
        $statusFilter = (string) $request->query('status', '');
        $validityFilter = (string) $request->query('validity', '');

        $electricians = Electrician::query()
            ->with(['address.district', 'address.municipality', 'address.barangay'])
            ->withCount('complaints')
            ->when($searchText !== '', function ($query) use ($searchText) {
                $query->where(function ($searchQuery) use ($searchText) {
                    $searchQuery->where('control_number', 'LIKE', "%{$searchText}%")
                        ->orWhere('first_name', 'LIKE', "%{$searchText}%")
                        ->orWhere('last_name', 'LIKE', "%{$searchText}%");
                });
            })
            ->when(array_key_exists((int) $statusFilter, Electrician::STATUS_LABELS), fn ($query) => $query->where('application_status', (int) $statusFilter))
            ->when(array_key_exists($validityFilter, Electrician::VALIDITY_FILTER_LABELS), fn ($query) => $query->withValidity($validityFilter))
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('electrician.index', compact('electricians', 'searchText', 'statusFilter', 'validityFilter'));
    }

    public function create(): View
    {
        return view('electrician.create', $this->formOptions(new Electrician()));
    }

    public function store(ElectricianRequest $request): RedirectResponse
    {
        $this->electricianRegistrationService->create($request->validated(), (int) Auth::id());

        return redirect()->route('electrician.index')->withSuccess('Record Successfully Created!');
    }

    public function edit(Electrician $electrician): View
    {
        $electrician->load(['address', 'accountDetail', 'educationalBackgrounds']);

        return view('electrician.edit', $this->formOptions($electrician));
    }

    public function update(ElectricianRequest $request, Electrician $electrician): RedirectResponse
    {
        $this->electricianRegistrationService->update($electrician, $request->validated());

        return redirect()->route('electrician.index')->withSuccess('Record Successfully Updated!');
    }

    public function destroy(Electrician $electrician): RedirectResponse
    {
        $referencingLabels = $electrician->referencingRecordLabels();

        if ($referencingLabels !== []) {
            return redirect()->route('electrician.index')
                ->withError('This electrician cannot be deleted because it is referenced by: '.implode(', ', $referencingLabels).'.');
        }

        $electrician->delete();

        return redirect()->route('electrician.index')->withSuccess('Record Successfully deleted!');
    }

    /** One electrician's details with all of their complaints. */
    public function complaints(Electrician $electrician): View
    {
        $electrician->load([
            'address.district', 'address.municipality', 'address.barangay',
            'complaints' => fn ($query) => $query->orderByDesc('date'),
        ]);

        return view('electrician.complaints', compact('electrician'));
    }

    /** Dropdown lists for the form, with the saved (or re-submitted) address already loaded. */
    private function formOptions(Electrician $electrician): array
    {
        $selectedDistrictId = old('district', $electrician->address?->district_id);
        $selectedMunicipalityId = old('municipality', $electrician->address?->municipality_id);
        $selectedAccountNumber = old('electric_service_details', $electrician->accountDetail?->account_no);

        return [
            'electrician' => $electrician,
            'districts' => District::orderBy('district_name')->get(),
            'municipalities' => $selectedDistrictId ? Municipality::where('district_id', $selectedDistrictId)->orderBy('municipality_name')->get() : collect(),
            'barangays' => $selectedMunicipalityId ? Barangay::where('municipality_id', $selectedMunicipalityId)->orderBy('barangay_name')->get() : collect(),
            'selectedAccount' => $selectedAccountNumber ? $this->billingAccount($selectedAccountNumber) : null,
        ];
    }

    /** The account shown in the "Electric Service Details" box, read from Billing. */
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
