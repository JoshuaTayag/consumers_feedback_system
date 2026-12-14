<?php

namespace App\Http\Controllers\DataManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\DataManagement\KwhMeterDamageCauseTypeRequest;
use App\Models\DataManagement\KwhMeterDamageCauseType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KwhMeterDamageCauseTypeController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:kwh-meter-damage-cause-list|kwh-meter-damage-cause-create|kwh-meter-damage-cause-edit|kwh-meter-damage-cause-delete', ['only' => ['index']]);
        $this->middleware('permission:kwh-meter-damage-cause-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:kwh-meter-damage-cause-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:kwh-meter-damage-cause-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request): View
    {
        $kwhMeterDamageCauseTypes = KwhMeterDamageCauseType::query()
            ->when($request->filled('name'), fn ($query) => $query->where('name', 'like', '%'.$request->input('name').'%'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('data_management.kwh_meter_damage_cause.index', compact('kwhMeterDamageCauseTypes'));
    }

    public function create(): View
    {
        return view('data_management.kwh_meter_damage_cause.create');
    }

    public function store(KwhMeterDamageCauseTypeRequest $request): RedirectResponse
    {
        KwhMeterDamageCauseType::create($request->validated());

        return redirect()->route('kwh-meter-damage-cause-types.index')->with('success', 'Kwh Meter Damage Cause Type created successfully.');
    }

    public function edit(KwhMeterDamageCauseType $kwhMeterDamageCauseType): View
    {
        return view('data_management.kwh_meter_damage_cause.edit', compact('kwhMeterDamageCauseType'));
    }

    public function update(KwhMeterDamageCauseTypeRequest $request, KwhMeterDamageCauseType $kwhMeterDamageCauseType): RedirectResponse
    {
        $kwhMeterDamageCauseType->update($request->validated());

        return redirect()->route('kwh-meter-damage-cause-types.index')->with('success', 'Kwh Meter Damage Cause Type updated successfully.');
    }

    public function destroy(KwhMeterDamageCauseType $kwhMeterDamageCauseType): RedirectResponse
    {
        $referencingLabels = $kwhMeterDamageCauseType->referencingRecordLabels();

        if ($referencingLabels !== []) {
            return redirect()->route('kwh-meter-damage-cause-types.index')->with(
                'error',
                'This damage cause type cannot be deleted because it is referenced by: '.implode(', ', $referencingLabels).'.'
            );
        }

        $kwhMeterDamageCauseType->delete();

        return redirect()->route('kwh-meter-damage-cause-types.index')->with('success', 'Kwh Meter Damage Cause Type deleted successfully.');
    }
}
