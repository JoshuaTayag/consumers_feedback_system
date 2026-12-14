<?php

namespace App\Http\Controllers\PowerHouse\DataManagement\Warehousing;

use App\Http\Controllers\Controller;
use App\Http\Requests\PowerHouse\DataManagement\MeterTypeRequest;
use App\Models\DataManagement\MeterType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MeterTypeController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:kwh-meter-type-list|kwh-meter-type-create|kwh-meter-type-edit|kwh-meter-type-delete', ['only' => ['index']]);
        $this->middleware('permission:kwh-meter-type-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:kwh-meter-type-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:kwh-meter-type-delete', ['only' => ['destroy']]);
    }

    public function index(): View
    {
        $meterTypes = MeterType::orderByDesc('id')->paginate(10);

        return view('power_house.warehousing.data_management.meter_type.index', compact('meterTypes'));
    }

    public function create(): View
    {
        return view('power_house.warehousing.data_management.meter_type.create');
    }

    public function store(MeterTypeRequest $request): RedirectResponse
    {
        MeterType::create($request->validated());

        return redirect()->route('meter-type.index')->with('success', 'Meter Type created successfully.');
    }

    public function edit(MeterType $meterType): View
    {
        return view('power_house.warehousing.data_management.meter_type.edit', compact('meterType'));
    }

    public function update(MeterTypeRequest $request, MeterType $meterType): RedirectResponse
    {
        $meterType->update($request->validated());

        return redirect()->route('meter-type.index')->with('success', 'Meter Type updated successfully.');
    }

    public function destroy(MeterType $meterType): RedirectResponse
    {
        $referencingRecordLabels = $meterType->referencingRecordLabels();

        if ($referencingRecordLabels !== []) {
            return redirect()->route('meter-type.index')
                ->with('error', 'This Meter Type cannot be deleted because it is referenced by: '.implode(', ', $referencingRecordLabels).'.');
        }

        $meterType->delete();

        return redirect()->route('meter-type.index')->with('success', 'Meter Type deleted successfully.');
    }
}
