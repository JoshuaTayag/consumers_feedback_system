<?php

namespace App\Http\Controllers\Membership;

use App\Http\Controllers\Controller;
use App\Http\Requests\Membership\PreMembershipRequest;
use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\District;
use App\Models\DataManagement\Municipality;
use App\Models\Premembership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PreMembershipController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:pre-membership-list|pre-membership-create|pre-membership-edit|pre-membership-delete', ['only' => ['index']]);
        $this->middleware('permission:pre-membership-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:pre-membership-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:pre-membership-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request): View
    {
        $searchText = trim((string) $request->query('search', ''));
        $placeFilter = (string) $request->query('place', '');
        $conductorFilter = (string) $request->query('conductor', '');

        $preMembers = Premembership::query()
            ->with(['district', 'municipality', 'barangay'])
            ->when($searchText !== '', fn ($query) => $query->search($searchText))
            ->when($placeFilter !== '', fn ($query) => $query->where('place_conducted', $placeFilter))
            ->when($conductorFilter !== '', fn ($query) => $query->where('pms_conductor', 'LIKE', trim($conductorFilter).'%'))
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('membership.pre_membership.index', compact('preMembers', 'searchText', 'placeFilter', 'conductorFilter'));
    }

    public function create(): View
    {
        return view('membership.pre_membership.create', $this->formOptions(new Premembership()));
    }

    public function store(PreMembershipRequest $request): RedirectResponse
    {
        Premembership::create($request->preMemberAttributes());

        return redirect()->route('pre_membership_index')->withSuccess('Record Successfully Created!');
    }

    public function edit(Premembership $preMembership): View
    {
        return view('membership.pre_membership.edit', $this->formOptions($preMembership));
    }

    public function update(PreMembershipRequest $request, Premembership $preMembership): RedirectResponse
    {
        $preMembership->update($request->preMemberAttributes());

        return redirect()->route('pre_membership_index')->withSuccess('Record Successfully Updated!');
    }

    public function destroy(Premembership $preMembership): RedirectResponse
    {
        $preMembership->delete();

        return redirect()->route('pre_membership_index')->withSuccess('Record Successfully deleted!');
    }

    /** Dropdown lists for the form, with the saved (or re-submitted) address already loaded. */
    private function formOptions(Premembership $preMember): array
    {
        $selectedDistrictId = old('district', $preMember->district_id);
        $selectedMunicipalityId = old('municipality', $preMember->municipality_id);

        return [
            'preMember' => $preMember,
            'districts' => District::orderBy('district_name')->get(),
            'municipalities' => $selectedDistrictId ? Municipality::where('district_id', $selectedDistrictId)->orderBy('municipality_name')->get() : collect(),
            'barangays' => $selectedMunicipalityId ? Barangay::where('municipality_id', $selectedMunicipalityId)->orderBy('barangay_name')->get() : collect(),
            'selectedDistrictId' => $selectedDistrictId,
            'selectedMunicipalityId' => $selectedMunicipalityId,
            'selectedBarangayId' => old('barangay', $preMember->barangay_id),
        ];
    }
}
