<?php

namespace App\Http\Controllers\DataManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\DataManagement\AreaRequest;
use App\Models\DataManagement\Area;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AreaController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:area-list|area-create|area-edit|area-delete', ['only' => ['index']]);
        $this->middleware('permission:area-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:area-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:area-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request): View
    {
        $areas = Area::with('feeders')
            ->when($request->filled('name'), fn ($query) => $query->where('name', 'like', '%'.$request->input('name').'%'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('data_management.areas.index', compact('areas'));
    }

    public function create(): View
    {
        return view('data_management.areas.create');
    }

    public function store(AreaRequest $request): RedirectResponse
    {
        Area::create($request->validated());

        return redirect()->route('areas.index')->with('success', 'Area created successfully.');
    }

    public function edit(Area $area): View
    {
        return view('data_management.areas.edit', compact('area'));
    }

    public function update(AreaRequest $request, Area $area): RedirectResponse
    {
        $area->update($request->validated());

        return redirect()->route('areas.index')->with('success', 'Area updated successfully.');
    }

    public function destroy(Area $area): RedirectResponse
    {
        $referencingLabels = $area->referencingRecordLabels();

        if ($referencingLabels !== []) {
            return redirect()->route('areas.index')->with(
                'error',
                'This area cannot be deleted because it is referenced by: '.implode(', ', $referencingLabels).'.'
            );
        }

        $area->delete();

        return redirect()->route('areas.index')->with('success', 'Area deleted successfully.');
    }

    /**
     * All areas with their feeders, for the AJAX dropdowns (GET /api/areas).
     */
    public function fetchAreas(): JsonResponse
    {
        return response()->json([
            'data' => Area::with('feeders:id,area_id,feeder_name')->orderBy('name')->get(),
        ]);
    }
}
