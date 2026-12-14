<?php

namespace App\Http\Controllers\ChangeMeter;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeMeter\ChangeMeterLeadContractorRequest;
use App\Models\ChangeMeterLeadContractor;
use App\Services\ChangeMeter\LeadContractorSignatureStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ChangeMeterLeadContractorController extends Controller
{
    public function __construct(private readonly LeadContractorSignatureStorage $signatureStorage)
    {
        $this->middleware('permission:change-meter-contractor-list|change-meter-contractor-create|change-meter-contractor-edit|change-meter-contractor-delete', ['only' => ['index']]);
        $this->middleware('permission:change-meter-contractor-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:change-meter-contractor-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:change-meter-contractor-delete', ['only' => ['destroy']]);
    }

    public function index(): View
    {
        $leadContractors = ChangeMeterLeadContractor::withCount('contractors')->orderBy('contractor_team_leader_full_name')->paginate(10);

        return view('service_connect_order.change_meter.contractor_team_lead.index', compact('leadContractors'));
    }

    public function create(): View
    {
        return view('service_connect_order.change_meter.contractor_team_lead.create');
    }

    public function store(ChangeMeterLeadContractorRequest $request): RedirectResponse
    {
        $leadContractorAttributes = $request->safe()->except('signature');

        if ($request->hasFile('signature')) {
            $leadContractorAttributes['signature_path'] = $this->signatureStorage->store($request->file('signature'));
        }

        ChangeMeterLeadContractor::create($leadContractorAttributes);

        return redirect()->route('change-meter-lead-contractor.index')->with('success', 'Lead Contractor created successfully.');
    }

    public function edit(ChangeMeterLeadContractor $changeMeterLeadContractor): View
    {
        return view('service_connect_order.change_meter.contractor_team_lead.edit', ['leadContractor' => $changeMeterLeadContractor]);
    }

    public function update(ChangeMeterLeadContractorRequest $request, ChangeMeterLeadContractor $changeMeterLeadContractor): RedirectResponse
    {
        $leadContractorAttributes = $request->safe()->except('signature');
        $previousSignaturePath = $changeMeterLeadContractor->signature_path;

        if ($request->hasFile('signature')) {
            $leadContractorAttributes['signature_path'] = $this->signatureStorage->store($request->file('signature'));
        }

        $changeMeterLeadContractor->update($leadContractorAttributes);

        if ($changeMeterLeadContractor->signature_path !== $previousSignaturePath) {
            $this->deleteSignatureIfUnused($previousSignaturePath);
        }

        return redirect()->route('change-meter-lead-contractor.index')->with('success', 'Lead Contractor updated successfully.');
    }

    public function destroy(ChangeMeterLeadContractor $changeMeterLeadContractor): RedirectResponse
    {
        $referencingRecordLabels = $changeMeterLeadContractor->referencingRecordLabels();

        if ($referencingRecordLabels !== []) {
            return redirect()->route('change-meter-lead-contractor.index')
                ->with('error', 'This team lead cannot be deleted because it is referenced by: '.implode(', ', $referencingRecordLabels).'.');
        }

        $changeMeterLeadContractor->delete();
        $this->deleteSignatureIfUnused($changeMeterLeadContractor->signature_path);

        return redirect()->route('change-meter-lead-contractor.index')->with('success', 'Lead Contractor deleted successfully.');
    }

    /**
     * Identical uploads share one file (named by content hash), so only delete it when no other team lead uses it.
     */
    private function deleteSignatureIfUnused(?string $signaturePath): void
    {
        if ($signaturePath && ! ChangeMeterLeadContractor::where('signature_path', $signaturePath)->exists()) {
            $this->signatureStorage->delete($signaturePath);
        }
    }
}
