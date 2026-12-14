<?php

namespace App\Http\Controllers\ChangeMeter;

use App\Helpers\Helper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeMeter\ChangeMeterRequestSlipRequest;
use App\Http\Requests\ChangeMeter\RejectChangeMeterRequestSlipRequest;
use App\Models\ChangeMeterRequestSlip;
use App\Models\DataManagement\Area;
use App\Models\DataManagement\KwhMeterDamageCauseType;
use App\Models\DataManagement\Municipality;
use App\Services\ChangeMeter\SlipAccountAvailability;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ChangeMeterRequestSlipController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:change-meter-request-slip-list|change-meter-request-slip-create|change-meter-request-slip-edit|change-meter-request-slip-delete', ['only' => ['index', 'details']]);
        $this->middleware('permission:change-meter-request-slip-create', ['only' => ['create', 'store', 'checkAccount']]);
        $this->middleware('permission:change-meter-request-slip-edit', ['only' => ['edit', 'update', 'reject']]);
        $this->middleware('permission:change-meter-request-slip-delete', ['only' => ['destroy']]);
    }

    /**
     * The list, also used by the search form (route change-meter-request-slip.search).
     */
    public function index(Request $request): View
    {
        $changeMeterRequestSlips = ChangeMeterRequestSlip::with(['municipality', 'barangay', 'createdBy.employee'])
            ->when($request->filled('search'), function (Builder $query) use ($request) {
                $searchTerm = '%'.$request->input('search').'%';

                $query->where(fn (Builder $searchQuery) => $searchQuery
                    ->where('control_no', 'like', $searchTerm)
                    ->orWhere('first_name', 'like', $searchTerm)
                    ->orWhere('last_name', 'like', $searchTerm)
                    ->orWhere('account_number', 'like', $searchTerm)
                    ->orWhere('meter_no', 'like', $searchTerm));
            })
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->input('status')))
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        $slipStatusCounts = $this->slipStatusCounts();

        return view('service_connect_order.change_meter.request_slip.index', compact('changeMeterRequestSlips', 'slipStatusCounts'));
    }

    public function create(): View
    {
        return view('service_connect_order.change_meter.request_slip.create', $this->formOptions());
    }

    public function store(ChangeMeterRequestSlipRequest $request): RedirectResponse
    {
        $slipAttributes = $request->slipAttributes();
        $slipAttributes['created_by'] = $request->user()->id;
        $slipAttributes['control_no'] = Helper::IDGeneratorChangeMeter(new ChangeMeterRequestSlip(), 'control_no', 5, date('y'), 'CMS');

        ChangeMeterRequestSlip::create($slipAttributes);

        return redirect()->route('change-meter-request-slip.index')->with('success', 'Change Meter Request Slip created successfully.');
    }

    public function edit(ChangeMeterRequestSlip $changeMeterRequestSlip): View|RedirectResponse
    {
        if (! $changeMeterRequestSlip->canBeChanged()) {
            return $this->onlyPendingSlipsResponse('edited');
        }

        return view('service_connect_order.change_meter.request_slip.edit', ['changeMeterRequestSlip' => $changeMeterRequestSlip] + $this->formOptions());
    }

    public function update(ChangeMeterRequestSlipRequest $request, ChangeMeterRequestSlip $changeMeterRequestSlip): RedirectResponse
    {
        if (! $changeMeterRequestSlip->canBeChanged()) {
            return $this->onlyPendingSlipsResponse('edited');
        }

        $changeMeterRequestSlip->update($request->slipAttributes());

        return redirect()->route('change-meter-request-slip.index')->with('success', 'Change Meter Request Slip updated successfully.');
    }

    public function destroy(ChangeMeterRequestSlip $changeMeterRequestSlip): RedirectResponse
    {
        if (! $changeMeterRequestSlip->canBeChanged()) {
            return $this->onlyPendingSlipsResponse('deleted');
        }

        $changeMeterRequestSlip->delete();

        return redirect()->route('change-meter-request-slip.index')->with('success', 'Change Meter Request Slip deleted successfully.');
    }

    public function reject(RejectChangeMeterRequestSlipRequest $request): RedirectResponse
    {
        $changeMeterRequestSlip = ChangeMeterRequestSlip::findOrFail($request->validated('request_slip_id'));

        if (! $changeMeterRequestSlip->canBeChanged()) {
            return $this->onlyPendingSlipsResponse('rejected');
        }

        $changeMeterRequestSlip->status = ChangeMeterRequestSlip::STATUS_REJECTED;
        $changeMeterRequestSlip->rejection_remarks = $request->validated('rejection_reason');
        $changeMeterRequestSlip->rejected_by = $request->user()->id;
        $changeMeterRequestSlip->save();

        return redirect()->route('change-meter-request-slip.index')->with('success', 'Change Meter Request Slip rejected.');
    }

    /**
     * Live check on the create form.
     */
    public function checkAccount(Request $request, SlipAccountAvailability $slipAccountAvailability): JsonResponse
    {
        $blockingReason = $request->filled('account_number')
            ? $slipAccountAvailability->blockingReason((string) $request->input('account_number'))
            : null;

        return response()->json([
            'exists' => $blockingReason !== null,
            'message' => $blockingReason,
        ]);
    }

    /**
     * Data for the slip details popup on the list page.
     */
    public function details(ChangeMeterRequestSlip $changeMeterRequestSlip): JsonResponse
    {
        $changeMeterRequestSlip->load([
            'municipality:id,municipality_name',
            'barangay:id,barangay_name',
            'changeMeterRequest.area',
            'changeMeterRequest.feeder',
            'changeMeterRequest.municipality:id,municipality_name',
            'changeMeterRequest.barangay:id,barangay_name',
            'rejectedBy.employee',
        ]);

        $slipDetails = $changeMeterRequestSlip->only([
            'id', 'control_no', 'first_name', 'middle_name', 'last_name', 'contact_no', 'account_number',
            'meter_no', 'reading', 'reason_for_change_meter', 'requested_by', 'sitio', 'landmark', 'status',
            'rejection_remarks', 'created_at', 'municipality', 'barangay', 'change_meter_request',
        ]);
        $slipDetails['change_meter_request'] = $changeMeterRequestSlip->changeMeterRequest;
        $slipDetails['rejected_by'] = $changeMeterRequestSlip->rejectedBy
            ? ['name' => $changeMeterRequestSlip->rejected_name]
            : null;

        return response()->json(['slip' => $slipDetails]);
    }

    private function formOptions(): array
    {
        return [
            'areas' => Area::with('feeders:id,area_id,feeder_name')->orderBy('id')->get(),
            'municipalities' => Municipality::orderBy('municipality_name')->get(),
            'employees' => DB::connection('prismSystemConnection')
                ->table('employee')
                ->select(DB::raw("CONCAT(lastname, ', ', firstname, ' ', LEFT(middlename, 1), '.') as fullname"))
                ->orderBy('lastname')
                ->get(),
            'damageCauses' => KwhMeterDamageCauseType::select('id', 'name')->orderBy('name')->get(),
        ];
    }

    private function onlyPendingSlipsResponse(string $action): RedirectResponse
    {
        return redirect()->route('change-meter-request-slip.index')
            ->with('error', "Only pending slips not yet linked to a change meter request can be {$action}.");
    }

    /**
     * Slip counts per status for the cards: total, today, yesterday and older. One query.
     */
    private function slipStatusCounts(): array
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $statusKeys = [
            ChangeMeterRequestSlip::STATUS_PENDING => 'pending',
            ChangeMeterRequestSlip::STATUS_ACCEPTED => 'accepted',
            ChangeMeterRequestSlip::STATUS_REJECTED => 'rejected',
        ];

        $slipStatusCounts = [];
        foreach (['total', 'today', 'yesterday', 'old_transactions'] as $period) {
            $slipStatusCounts[$period] = array_fill_keys(array_values($statusKeys), 0);
        }

        $countsPerStatus = ChangeMeterRequestSlip::query()
            ->selectRaw('status')
            ->selectRaw('COUNT(*) AS total_count')
            ->selectRaw('SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) AS today_count', [$today])
            ->selectRaw('SUM(CASE WHEN created_at >= ? AND created_at < ? THEN 1 ELSE 0 END) AS yesterday_count', [$yesterday, $today])
            ->selectRaw('SUM(CASE WHEN created_at < ? THEN 1 ELSE 0 END) AS old_count', [$yesterday])
            ->whereIn('status', array_keys($statusKeys))
            ->groupBy('status')
            ->get();

        foreach ($countsPerStatus as $statusCount) {
            $statusKey = $statusKeys[(int) $statusCount->status];
            $slipStatusCounts['total'][$statusKey] = (int) $statusCount->total_count;
            $slipStatusCounts['today'][$statusKey] = (int) $statusCount->today_count;
            $slipStatusCounts['yesterday'][$statusKey] = (int) $statusCount->yesterday_count;
            $slipStatusCounts['old_transactions'][$statusKey] = (int) $statusCount->old_count;
        }

        return $slipStatusCounts;
    }
}
