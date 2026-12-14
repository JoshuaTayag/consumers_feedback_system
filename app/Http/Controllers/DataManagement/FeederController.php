<?php

namespace App\Http\Controllers\DataManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\DataManagement\FeederRequest;
use App\Models\DataManagement\Area;
use App\Models\DataManagement\Feeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeederController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:feeder-list|feeder-create|feeder-edit|feeder-delete', ['only' => ['index']]);
        $this->middleware('permission:feeder-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:feeder-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:feeder-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request): View
    {
        $feeders = Feeder::with(['area' => fn ($query) => $query->withTrashed()])
            ->when($request->filled('name'), fn ($query) => $query->where('feeder_name', 'like', '%'.$request->input('name').'%'))
            ->orderBy('area_id')
            ->paginate(15)
            ->withQueryString();

        return view('data_management.feeders.index', compact('feeders'));
    }

    public function create(): View
    {
        $areas = Area::orderBy('name')->get();

        return view('data_management.feeders.create', compact('areas'));
    }

    public function store(FeederRequest $request): RedirectResponse
    {
        Feeder::create($request->validated());

        return redirect()->route('feeders.index')->with('success', 'Feeder created successfully.');
    }

    public function edit(Feeder $feeder): View
    {
        $areas = Area::orderBy('name')->get();

        return view('data_management.feeders.edit', compact('feeder', 'areas'));
    }

    public function update(FeederRequest $request, Feeder $feeder): RedirectResponse
    {
        $feeder->update($request->validated());

        return redirect()->route('feeders.index')->with('success', 'Feeder updated successfully.');
    }

    public function destroy(Feeder $feeder): RedirectResponse
    {
        $referencingLabels = $feeder->referencingRecordLabels();

        if ($referencingLabels !== []) {
            return redirect()->route('feeders.index')->with(
                'error',
                'This feeder cannot be deleted because it is referenced by: '.implode(', ', $referencingLabels).'.'
            );
        }

        $feeder->delete();

        return redirect()->route('feeders.index')->with('success', 'Feeder deleted successfully.');
    }

    /**
     * The feeders of one area, for the AJAX dropdowns (GET /api/feeders?area_id=).
     */
    public function fetchFeeders(Request $request): JsonResponse
    {
        if (! $request->filled('area_id')) {
            return response()->json(['data' => []]);
        }

        return response()->json([
            'data' => Feeder::where('area_id', $request->input('area_id'))->orderBy('feeder_name')->get(),
        ]);
    }
}
