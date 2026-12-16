<?php

namespace App\Http\Controllers\Electrician;

use App\Http\Controllers\Controller;
use App\Http\Requests\Electrician\ElectricianActivityRequest;
use App\Models\BarangayElectrician\ElectricianActivity;
use App\Models\DataManagement\District;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ElectricianActivityController extends Controller
{
    public function __construct()
    {
        $this->middleware(ElectricianController::LIST_PERMISSIONS, ['only' => ['index']]);
        $this->middleware('permission:electrician-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:electrician-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:electrician-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request): View
    {
        $searchText = trim((string) $request->query('search', ''));

        $electricianActivities = ElectricianActivity::query()
            ->withCount('attendees')
            ->when($searchText !== '', function ($query) use ($searchText) {
                $query->where(function ($searchQuery) use ($searchText) {
                    $searchQuery->where('activity_name', 'LIKE', "%{$searchText}%")
                        ->orWhere('facilited_by', 'LIKE', "%{$searchText}%")
                        ->orWhere('venue', 'LIKE', "%{$searchText}%");
                });
            })
            ->orderByDesc('date_conducted_from')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('electrician.activity.index', compact('electricianActivities', 'searchText'));
    }

    public function create(): View
    {
        return view('electrician.activity.create', $this->formOptions(new ElectricianActivity()));
    }

    public function store(ElectricianActivityRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $electricianActivity = ElectricianActivity::create($this->activityAttributes($request->validated()));
            $electricianActivity->attendees()->sync($request->validated('attendees'));
        });

        return redirect()->route('electricianActivityIndex')->withSuccess('Record successfully created!');
    }

    public function edit(ElectricianActivity $electricianActivity): View
    {
        return view('electrician.activity.edit', $this->formOptions($electricianActivity));
    }

    public function update(ElectricianActivityRequest $request, ElectricianActivity $electricianActivity): RedirectResponse
    {
        DB::transaction(function () use ($request, $electricianActivity) {
            $electricianActivity->update($this->activityAttributes($request->validated()));
            $electricianActivity->attendees()->sync($request->validated('attendees'));
        });

        return redirect()->route('electricianActivityIndex')->withSuccess('Record successfully updated!');
    }

    public function destroy(ElectricianActivity $electricianActivity): RedirectResponse
    {
        DB::transaction(function () use ($electricianActivity) {
            $electricianActivity->attendees()->detach();
            $electricianActivity->delete();
        });

        return redirect()->route('electricianActivityIndex')->withSuccess('Record successfully deleted!');
    }

    private function activityAttributes(array $validated): array
    {
        return [
            'activity_name' => $validated['name_of_activity'],
            'facilited_by' => $validated['conducted_by'],
            'date_conducted_from' => $validated['date_of_activity_start'],
            'date_conducted_to' => $validated['date_of_activity_end'],
            'time_conducted_from' => $validated['time_conducted_start'],
            'time_conducted_to' => $validated['time_conducted_end'],
            'venue' => $validated['venue'],
            'target_participants' => $validated['participants'],
            'status' => 0,
        ];
    }

    private function formOptions(ElectricianActivity $electricianActivity): array
    {
        $selectedAttendeeIds = old('attendees');

        return [
            'electricianActivity' => $electricianActivity,
            'districts' => District::orderBy('district_name')->get(),
            'selectedAttendees' => $selectedAttendeeIds !== null
                ? \App\Models\Electrician::whereIn('id', (array) $selectedAttendeeIds)->orderBy('last_name')->get()
                : $electricianActivity->attendees()->orderBy('last_name')->get(),
        ];
    }
}
