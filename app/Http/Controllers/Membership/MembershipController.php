<?php

namespace App\Http\Controllers\Membership;

use App\Http\Controllers\Controller;
use App\Http\Requests\Membership\MembershipRequest;
use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\District;
use App\Models\DataManagement\Municipality;
use App\Models\Membership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MembershipController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:membership-list|membership-create|membership-edit|membership-delete', ['only' => ['index']]);
        $this->middleware('permission:membership-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:membership-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:membership-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request): View
    {
        $searchText = trim((string) $request->query('search', ''));
        $statusFilter = (string) $request->query('status', '');
        $typeFilter = (string) $request->query('type', '');

        $members = Membership::query()
            ->when($searchText !== '', fn ($query) => $query->search($searchText))
            ->when(in_array($statusFilter, Membership::statusOptions(), true), fn ($query) => $query->where('Status', $statusFilter))
            ->when(in_array($typeFilter, Membership::typeOptions(), true), fn ($query) => $query->where('MemType', $typeFilter))
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('membership.index', compact('members', 'searchText', 'statusFilter', 'typeFilter'));
    }

    public function create(): View
    {
        return view('membership.create', $this->formOptions(new Membership()));
    }

    public function store(MembershipRequest $request): RedirectResponse
    {
        Membership::create($request->memberAttributes());

        return redirect()->route('membership.index')->withSuccess('Record Successfully Created!');
    }

    public function edit(Membership $membership): View
    {
        return view('membership.edit', $this->formOptions($membership));
    }

    public function update(MembershipRequest $request, Membership $membership): RedirectResponse
    {
        $membership->update($request->memberAttributes());

        return redirect()->route('membership.index')->withSuccess('Record Successfully Updated!');
    }

    public function destroy(Membership $membership): RedirectResponse
    {
        $membership->delete();

        return redirect()->route('membership.index')->withSuccess('Record Successfully deleted!');
    }

    /**
     * Dropdown lists for the form. The legacy table saves the address as names, so the
     * saved names are matched back to the district, municipality and barangay lists.
     */
    private function formOptions(Membership $member): array
    {
        $savedDistrict = $member->exists ? District::where('district_name', $member->text('District'))->first() : null;
        $savedMunicipality = $savedDistrict
            ? Municipality::where('district_id', $savedDistrict->id)->where('municipality_name', $member->text('Municipality'))->first()
            : null;
        $savedBarangay = $savedMunicipality
            ? Barangay::where('municipality_id', $savedMunicipality->id)->where('barangay_name', $member->text('Brgy'))->first()
            : null;

        $selectedDistrictId = old('district', $savedDistrict?->id);
        $selectedMunicipalityId = old('municipality', $savedMunicipality?->id);

        return [
            'member' => $member,
            'districts' => District::orderBy('district_name')->get(),
            'municipalities' => $selectedDistrictId ? Municipality::where('district_id', $selectedDistrictId)->orderBy('municipality_name')->get() : collect(),
            'barangays' => $selectedMunicipalityId ? Barangay::where('municipality_id', $selectedMunicipalityId)->orderBy('barangay_name')->get() : collect(),
            'selectedDistrictId' => $selectedDistrictId,
            'selectedMunicipalityId' => $selectedMunicipalityId,
            'selectedBarangayId' => old('barangay', $savedBarangay?->id),
        ];
    }
}
