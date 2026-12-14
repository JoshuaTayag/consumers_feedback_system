<?php

namespace App\Http\Controllers\ChangeMeter;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeMeter\ChangeMeterContractorRequest;
use App\Models\ChangeMeterLeadContractor;
use App\Models\ChangeMeterRequestContractor;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ChangeMeterContractorController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:change-meter-contractor-list|change-meter-contractor-create|change-meter-contractor-edit|change-meter-contractor-delete', ['only' => ['index']]);
        $this->middleware('permission:change-meter-contractor-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:change-meter-contractor-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:change-meter-contractor-delete', ['only' => ['destroy']]);
    }

    public function index(): View
    {
        $contractors = ChangeMeterRequestContractor::with(['user', 'teamLeadContractor'])->orderBy('last_name')->paginate(10);

        return view('service_connect_order.change_meter.contractor.index', compact('contractors'));
    }

    public function create(): View
    {
        return view('service_connect_order.change_meter.contractor.create', $this->formOptions());
    }

    public function store(ChangeMeterContractorRequest $request): RedirectResponse
    {
        ChangeMeterRequestContractor::create($request->validated());

        return redirect()->route('change-meter-contractor.index')->with('success', 'Contractor created successfully.');
    }

    public function edit(ChangeMeterRequestContractor $changeMeterContractor): View
    {
        return view('service_connect_order.change_meter.contractor.edit', ['contractor' => $changeMeterContractor] + $this->formOptions());
    }

    public function update(ChangeMeterContractorRequest $request, ChangeMeterRequestContractor $changeMeterContractor): RedirectResponse
    {
        $changeMeterContractor->update($request->validated());

        return redirect()->route('change-meter-contractor.index')->with('success', 'Contractor updated successfully.');
    }

    public function destroy(ChangeMeterRequestContractor $changeMeterContractor): RedirectResponse
    {
        $referencingRecordLabels = $changeMeterContractor->referencingRecordLabels();

        if ($referencingRecordLabels !== []) {
            return redirect()->route('change-meter-contractor.index')
                ->with('error', 'This contractor cannot be deleted because it is referenced by: '.implode(', ', $referencingRecordLabels).'.');
        }

        $changeMeterContractor->delete();

        return redirect()->route('change-meter-contractor.index')->with('success', 'Contractor deleted successfully.');
    }

    private function formOptions(): array
    {
        return [
            'users' => User::orderBy('email')->pluck('email', 'id'),
            'leadContractors' => ChangeMeterLeadContractor::orderBy('contractor_team_leader_full_name')->get(),
        ];
    }
}
