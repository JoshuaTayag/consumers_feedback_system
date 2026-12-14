<?php

namespace App\Http\Controllers\ChangeMeter;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeMeter\ChangeMeterRequestRequest;
use App\Models\ChangeMeterRequest;
use App\Models\ChangeMeterRequestContractor;
use App\Models\ChangeMeterRequestSlip;
use App\Models\DataManagement\Area;
use App\Models\DataManagement\KwhMeterDamageCauseType;
use App\Models\DataManagement\Municipality;
use App\Models\KwhMeterRequest;
use App\Services\ChangeMeter\ChangeMeterRequestNotifier;
use App\Services\ChangeMeter\ChangeMeterRequestService;
use App\Services\SignatureService;
use App\Support\ChangeMeterPermissions;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ChangeMeterRequestController extends Controller
{
    private const PER_PAGE = 9;

    /** List filter => status value (null = pending / unacted). */
    private const STATUS_FILTERS = [
        'unacted' => null,
        'dispatched' => ChangeMeterRequest::STATUS_DISPATCHED,
        'acted_not_completed' => ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED,
        'acted_completed' => ChangeMeterRequest::STATUS_ACTED_COMPLETED,
    ];

    private const SEARCHABLE_COLUMNS = ['control_no', 'new_meter_no', 'old_meter_no', 'first_name', 'last_name', 'account_number'];

    public function __construct(
        private ChangeMeterRequestService $changeMeterRequestService,
        private ChangeMeterRequestNotifier $notifier,
        private SignatureService $signatureService,
    ) {
        $this->middleware('permission:'.ChangeMeterPermissions::ANY, ['only' => ['index', 'print']]);
        $this->middleware('permission:change-meter-request-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:change-meter-request-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:change-meter-request-delete', ['only' => ['destroy']]);
        // show/view stay open to every logged-in user: the Billing ledger and Meters pages link to them.
    }

    public function index(Request $request)
    {
        $searchTerm = trim((string) $request->input('search'));
        $statusFilter = $request->input('status');

        $changeMeterRequests = ChangeMeterRequest::query()
            ->with([
                'municipality', 'barangay', 'area', 'assignedMeter', 'changeMeterRequestCrew', 'changeMeterRequestTransaction',
                'changeMeterRequestSlips', 'kwhMeterRequest.meterType', 'createdBy.employee',
            ])
            ->when($searchTerm !== '', function ($query) use ($searchTerm) {
                $query->where(function ($searchQuery) use ($searchTerm) {
                    foreach (self::SEARCHABLE_COLUMNS as $column) {
                        $searchQuery->orWhere($column, 'like', '%'.$searchTerm.'%');
                    }
                });
            })
            ->when(in_array($statusFilter, array_keys(self::STATUS_FILTERS), true), function ($query) use ($statusFilter) {
                $statusValue = self::STATUS_FILTERS[$statusFilter];
                $statusValue === null ? $query->whereNull('status') : $query->where('status', $statusValue);
            })
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('service_connect_order.change_meter.index', [
            'changeMeterRequests' => $changeMeterRequests,
            'activeCrews' => $this->activeCrews(),
            'statusCounts' => ChangeMeterRequest::statusCounts(),
            'damageCauses' => KwhMeterDamageCauseType::pluck('name', 'id'),
        ]);
    }

    public function create()
    {
        return view('service_connect_order.change_meter.create_cm_request', [
            'municipalities' => Municipality::orderBy('municipality_name')->get(),
            'kwhMeterRequests' => $this->availableKwhMeterRequests(),
            'areas' => Area::with('feeders:id,area_id,feeder_name')->orderBy('id')->get(),
        ]);
    }

    public function store(ChangeMeterRequestRequest $request)
    {
        $accountNumber = $request->validated('electric_service_detail');
        $unfinishedRequest = ChangeMeterRequest::notYetActed()->where('account_number', $accountNumber)->first();

        if ($unfinishedRequest) {
            return redirect(route('indexCM'))->withWarning('This account has pending request! </br> Control No:'.$unfinishedRequest->control_no);
        }

        $acceptedSlip = null;
        if ($request->filled('request_slip_id')) {
            $acceptedSlip = ChangeMeterRequestSlip::find($request->validated('request_slip_id'));

            if (! $acceptedSlip || ! $acceptedSlip->canBeChanged()) {
                return redirect(route('change-meter-request-slip.index'))->withError('This slip is no longer pending, so it cannot be accepted.');
            }
        }

        try {
            $changeMeterRequest = $this->changeMeterRequestService->create(
                $request->changeMeterRequestAttributes(),
                $request->feeAmounts(),
                $request->housewiringDetails(),
                $acceptedSlip,
            );
        } catch (Throwable $exception) {
            Log::error('Creating a change meter request failed', ['account_number' => $accountNumber, 'error' => $exception->getMessage()]);

            return back()->withInput()->withError('The change meter request could not be saved. Nothing was changed. Please try again.');
        }

        $this->notifier->requestReceived($changeMeterRequest);

        $successMessage = 'Record Successfully Created! </br> SCO No:'.$changeMeterRequest->control_no;

        return redirect(route($acceptedSlip ? 'change-meter-request-slip.index' : 'indexCM'))->withSuccess($successMessage);
    }

    /**
     * Old links (e.g. pending transactions) point to the resource URL; send them to the view page.
     */
    public function show(string $id)
    {
        return redirect()->route('viewCM', $id);
    }

    public function view(string $id)
    {
        $changeMeterRequest = ChangeMeterRequest::with(['municipality', 'barangay', 'area', 'feeder', 'changeMeterRequestCrew', 'cmr_fees', 'damageCause'])->findOrFail($id);

        $signatureResult = $this->signatureService->getSignatures($changeMeterRequest->id);

        return view('service_connect_order.change_meter.view_acted_request', [
            'changeMeterRequest' => $changeMeterRequest,
            'signatures' => $signatureResult['success'] ? collect($signatureResult['data']) : collect(),
            'audits' => $changeMeterRequest->audits()->with('user')->latest()->get(),
        ]);
    }

    public function edit(string $id)
    {
        $changeMeterRequest = ChangeMeterRequest::with('cmr_fees', 'kwhMeterRequestSerialNumbers.meter.meterType')->findOrFail($id);

        if (! $changeMeterRequest->isEditable()) {
            return redirect(route('indexCM'))->withWarning('Only pending requests without an assigned meter can be updated.');
        }

        return view('service_connect_order.change_meter.edit_cm_request', [
            'changeMeterRequest' => $changeMeterRequest,
            'municipalities' => Municipality::orderBy('municipality_name')->get(),
            'kwhMeterRequests' => $this->availableKwhMeterRequests($changeMeterRequest->id),
            'areas' => Area::with('feeders:id,area_id,feeder_name')->orderBy('id')->get(),
        ]);
    }

    public function update(ChangeMeterRequestRequest $request, string $id)
    {
        $changeMeterRequest = ChangeMeterRequest::findOrFail($id);

        if (! $changeMeterRequest->isEditable()) {
            return redirect(route('indexCM'))->withWarning('Only pending requests without an assigned meter can be updated.');
        }

        try {
            $this->changeMeterRequestService->update(
                $changeMeterRequest,
                $request->changeMeterRequestAttributes(),
                $request->feeAmounts(),
                $request->housewiringDetails(),
            );
        } catch (Throwable $exception) {
            Log::error('Updating a change meter request failed', ['change_meter_request_id' => $changeMeterRequest->id, 'error' => $exception->getMessage()]);

            return back()->withInput()->withError('The change meter request could not be updated. Nothing was changed. Please try again.');
        }

        return redirect(route('indexCM'))->withSuccess('Record Successfully Updated! </br> SCO No:'.$changeMeterRequest->control_no);
    }

    public function destroy(string $id)
    {
        $changeMeterRequest = ChangeMeterRequest::findOrFail($id);

        if (! $changeMeterRequest->canBeArchived()) {
            return redirect(route('indexCM'))->withError('An ACTED - COMPLETED request cannot be archived. Reset its status first.');
        }

        try {
            $this->changeMeterRequestService->archive($changeMeterRequest);
        } catch (Throwable $exception) {
            Log::error('Archiving a change meter request failed', ['change_meter_request_id' => $changeMeterRequest->id, 'error' => $exception->getMessage()]);

            return back()->withError('The record could not be archived. Nothing was changed. Please try again.');
        }

        return redirect(route('indexCM'))->withSuccess('Record Successfully Archived!');
    }

    public function print(string $id)
    {
        $changeMeterRequest = ChangeMeterRequest::with(['municipality', 'barangay', 'changeMeterRequestCrew', 'cmr_fees'])->findOrFail($id);

        $coordinates = DB::connection('sqlSrvBilling')
            ->table('Consumers Table')
            ->where('Accnt No', $changeMeterRequest->account_number)
            ->first(['latitude', 'longitude']);

        $changeMeterRequest->latitude = $coordinates->latitude ?? null;
        $changeMeterRequest->longitude = $coordinates->longitude ?? null;

        $signatureResult = $this->signatureService->getSignatures($changeMeterRequest->id);
        $changeMeterRequest->signatures = $signatureResult['success'] ? collect($signatureResult['data']) : collect();

        return Pdf::loadView('service_connect_order.change_meter.print_cm_request_pdf', ['changeMeterRequest' => $changeMeterRequest])->stream();
    }

    /**
     * Active crews for the dispatch / transfer forms: "First, Last (Team Lead)".
     */
    private function activeCrews(): Collection
    {
        return ChangeMeterRequestContractor::with('teamLeadContractor')
            ->where('status', 1)
            ->orderBy('first_name')
            ->get()
            ->map(function (ChangeMeterRequestContractor $crew) {
                $displayName = $crew->first_name.', '.$crew->last_name;
                $teamLeadName = $crew->teamLeadContractor?->contractor_team_leader_full_name;

                return [
                    'id' => $crew->id,
                    'full_name' => $teamLeadName ? $displayName.' ('.$teamLeadName.')' : $displayName,
                ];
            });
    }

    /**
     * Approved kWh meter requests that still have meters left, as id => "Control No (Requester) - (Available: X/Total: Y)".
     * Acted - not completed change meter requests give their meter back, so they are not counted.
     */
    private function availableKwhMeterRequests(?int $changeMeterRequestIdBeingEdited = null): Collection
    {
        return KwhMeterRequest::select('id', 'control_no', 'quantity', 'user_id')
            ->whereNotNull('approved_at')
            ->with('user')
            ->withCount([
                'changeMeterRequests as used_quantity' => function ($query) use ($changeMeterRequestIdBeingEdited) {
                    $query->where(fn ($statusQuery) => $statusQuery->where('status', '<>', ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED)->orWhereNull('status'));

                    if ($changeMeterRequestIdBeingEdited) {
                        $query->where('id', '!=', $changeMeterRequestIdBeingEdited);
                    }
                },
            ])
            ->latest('id')
            ->get()
            ->filter(fn (KwhMeterRequest $kwhMeterRequest) => $kwhMeterRequest->quantity - $kwhMeterRequest->used_quantity > 0)
            ->mapWithKeys(function (KwhMeterRequest $kwhMeterRequest) {
                $availableQuantity = $kwhMeterRequest->quantity - $kwhMeterRequest->used_quantity;

                return [$kwhMeterRequest->id => $kwhMeterRequest->control_no.' ('.$kwhMeterRequest->user?->name.') - (Available: '.$availableQuantity.'/'.$kwhMeterRequest->quantity.')'];
            });
    }
}
