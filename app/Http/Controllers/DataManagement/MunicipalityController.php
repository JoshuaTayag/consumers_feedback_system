<?php

namespace App\Http\Controllers\DataManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\DataManagement\MunicipalityRequest;
use App\Models\DataManagement\District;
use App\Models\DataManagement\Municipality;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MunicipalityController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:municipality-list|municipality-create|municipality-edit|municipality-delete', ['only' => ['index']]);
        $this->middleware('permission:municipality-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:municipality-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:municipality-delete', ['only' => ['destroy']]);
    }

    public function index(): View
    {
        $municipalities = Municipality::with('district')
            ->orderBy('municipality_name')
            ->paginate(15);

        return view('data_management.municipalities.index', compact('municipalities'));
    }

    public function create(): View
    {
        $districts = District::orderBy('district_name')->get();

        return view('data_management.municipalities.create', compact('districts'));
    }

    public function store(MunicipalityRequest $request): RedirectResponse
    {
        Municipality::create($request->validated());

        return redirect()->route('municipalities.index')->with('success', 'Municipality created successfully.');
    }

    public function edit(Municipality $municipality): View
    {
        $districts = District::orderBy('district_name')->get();

        return view('data_management.municipalities.edit', compact('municipality', 'districts'));
    }

    public function update(MunicipalityRequest $request, Municipality $municipality): RedirectResponse
    {
        $municipality->update($request->validated());

        return redirect()->route('municipalities.index')->with('success', 'Municipality updated successfully.');
    }

    public function destroy(Municipality $municipality): RedirectResponse
    {
        $referencingLabels = $municipality->referencingRecordLabels();

        if ($referencingLabels !== []) {
            return redirect()->route('municipalities.index')->with(
                'error',
                'This municipality cannot be deleted because it is referenced by: '.implode(', ', $referencingLabels).'.'
            );
        }

        $municipality->delete();

        return redirect()->route('municipalities.index')->with('success', 'Municipality deleted successfully.');
    }
}
