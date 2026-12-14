<?php

namespace App\Http\Controllers\DataManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\DataManagement\BarangayRequest;
use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\Municipality;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BarangayController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:barangay-list|barangay-create|barangay-edit|barangay-delete', ['only' => ['index']]);
        $this->middleware('permission:barangay-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:barangay-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:barangay-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request): View
    {
        $barangays = Barangay::with(['municipality' => fn ($query) => $query->withTrashed()])
            ->when($request->filled('barangay'), fn ($query) => $query->where('barangay_name', 'like', '%'.$request->input('barangay').'%'))
            ->orderBy('barangay_name')
            ->paginate(15)
            ->withQueryString();

        return view('data_management.barangays.index', compact('barangays'));
    }

    public function create(): View
    {
        $municipalities = Municipality::orderBy('municipality_name')->get();

        return view('data_management.barangays.create', compact('municipalities'));
    }

    public function store(BarangayRequest $request): RedirectResponse
    {
        Barangay::create($request->validated());

        return redirect()->route('barangays.index')->with('success', 'Barangay created successfully.');
    }

    public function edit(Barangay $barangay): View
    {
        $municipalities = Municipality::orderBy('municipality_name')->get();

        return view('data_management.barangays.edit', compact('barangay', 'municipalities'));
    }

    public function update(BarangayRequest $request, Barangay $barangay): RedirectResponse
    {
        $barangay->update($request->validated());

        return redirect()->route('barangays.index')->with('success', 'Barangay updated successfully.');
    }

    public function destroy(Barangay $barangay): RedirectResponse
    {
        $referencingLabels = $barangay->referencingRecordLabels();

        if ($referencingLabels !== []) {
            return redirect()->route('barangays.index')->with(
                'error',
                'This barangay cannot be deleted because it is referenced by: '.implode(', ', $referencingLabels).'.'
            );
        }

        $barangay->delete();

        return redirect()->route('barangays.index')->with('success', 'Barangay deleted successfully.');
    }

    /**
     * Download every barangay with its municipality as a CSV file.
     */
    public function exportCsv(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $csvOutput = fopen('php://output', 'w');
            fputcsv($csvOutput, ['Barangay Name', 'Municipality Name']);

            Barangay::with(['municipality' => fn ($query) => $query->withTrashed()])
                ->orderBy('barangay_name')
                ->chunk(500, function ($barangays) use ($csvOutput) {
                    foreach ($barangays as $barangay) {
                        fputcsv($csvOutput, [
                            $barangay->barangay_name,
                            $barangay->municipality?->municipality_name ?? '',
                        ]);
                    }
                });

            fclose($csvOutput);
        }, 'barangays.csv', ['Content-Type' => 'text/csv']);
    }
}
