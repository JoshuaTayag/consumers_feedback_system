<?php

namespace App\Http\Controllers\PowerHouse\Warehousing;

use App\Http\Controllers\Controller;
use App\Http\Requests\KwhMeterRequest\AssignSerivNumberRequest;
use App\Http\Requests\KwhMeterRequest\KwhMeterRequestReportRequest;
use App\Http\Requests\KwhMeterRequest\KwhMeterRequestRequest;
use App\Http\Requests\KwhMeterRequest\LiquidateKwhMeterRequestRequest;
use App\Models\KwhMeterRequest;
use App\Models\KwhMeterRequestSerialNumber;
use App\Models\Pending;
use App\Models\User;
use App\Services\KwhMeterRequest\KwhMeterRequestPendingService;
use App\Services\Meter\MeterAvailabilityService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PDF;

class KwhMeterRequestController extends Controller
{
    private const ANY_PERMISSION = 'permission:kwh-meter-request-list|kwh-meter-request-create|kwh-meter-request-edit|kwh-meter-request-delete';

    public function __construct(
        private readonly KwhMeterRequestPendingService $kwhMeterRequestPendingService,
        private readonly MeterAvailabilityService $meterAvailabilityService,
    ) {
        $this->middleware(self::ANY_PERMISSION, ['only' => ['index', 'generateKwhMeterReport', 'KwhMeterPdfReport']]);
        $this->middleware('permission:kwh-meter-request-create', ['only' => ['create', 'store', 'liquidate']]);
        $this->middleware('permission:kwh-meter-request-edit', ['only' => ['edit', 'update', 'assignSeriv']]);
        $this->middleware('permission:kwh-meter-request-delete', ['only' => ['destroy']]);
    }

    public function index()
    {
        $kwhMeterRequests = KwhMeterRequest::with(['user', 'meterType', 'kwhMeterRequestSerialNumbers'])
            ->orderByDesc('id')
            ->paginate(15);

        return view('power_house.warehousing.kwh_meter_request.index', [
            'kwhMeterRequests' => $kwhMeterRequests,
            'users' => $this->selectableUsers(),
        ]);
    }

    public function create()
    {
        return view('power_house.warehousing.kwh_meter_request.create', [
            'users' => $this->selectableUsers(),
            'meterTypes' => $this->meterAvailabilityService->meterTypesWithAvailability(),
        ]);
    }

    public function store(KwhMeterRequestRequest $request)
    {
        $kwhMeterRequest = DB::transaction(function () use ($request) {
            $kwhMeterRequest = KwhMeterRequest::create($request->validated() + ['is_liquidated' => false]);
            $this->kwhMeterRequestPendingService->requestSubmitted($kwhMeterRequest);

            return $kwhMeterRequest;
        });

        return redirect()->route('kwh-meter-request.index')
            ->withSuccess("KWH Meter Request {$kwhMeterRequest->control_no} created successfully.");
    }

    public function show(KwhMeterRequest $kwhMeterRequest)
    {
        abort_unless($kwhMeterRequest->canBeViewedBy(auth()->user()), 403);

        $kwhMeterRequest->load([
            'user', 'meterType', 'approvedBy', 'checkedBy.employee', 'auditedBy.employee', 'liquidatedBy.employee',
            'kwhMeterRequestSerialNumbers.meter', 'kwhMeterRequestSerialNumbers.changeMeterRequest',
        ]);

        $auditTrail = Pending::where('table_name', KwhMeterRequestPendingService::TABLE_NAME)
            ->where('table_id', $kwhMeterRequest->id)
            ->with(['senderUser', 'recipientUser'])
            ->orderBy('created_at')
            ->get();

        $canAssignSeriv = $kwhMeterRequest->is_liquidated && auth()->user()->can('kwh-meter-request-edit');

        $serivNumbers = $canAssignSeriv
            ? DB::connection('prismWarehouseConnection')->table('seriv')
                ->where('approval_status', 2)
                ->orderByDesc('created_at')
                ->limit(1000)
                ->pluck('seriv_number')
            : collect();

        return view('power_house.warehousing.kwh_meter_request.show', compact('kwhMeterRequest', 'auditTrail', 'canAssignSeriv', 'serivNumbers'));
    }

    public function edit(KwhMeterRequest $kwhMeterRequest)
    {
        if (! $kwhMeterRequest->isWaitingForApproval()) {
            return redirect()->route('kwh-meter-request.index')->withError('Only requests waiting for approval can be edited.');
        }

        return view('power_house.warehousing.kwh_meter_request.edit', [
            'kwhMeterRequest' => $kwhMeterRequest,
            'users' => $this->selectableUsers(),
            'meterTypes' => $this->meterAvailabilityService->meterTypesWithAvailability($kwhMeterRequest->id),
        ]);
    }

    public function update(KwhMeterRequestRequest $request, KwhMeterRequest $kwhMeterRequest)
    {
        if (! $kwhMeterRequest->isWaitingForApproval()) {
            return redirect()->route('kwh-meter-request.index')->withError('Only requests waiting for approval can be edited.');
        }

        DB::transaction(function () use ($request, $kwhMeterRequest) {
            $kwhMeterRequest->update($request->validated());
            $this->kwhMeterRequestPendingService->requestEdited($kwhMeterRequest);
        });

        return redirect()->route('kwh-meter-request.index')->withSuccess('KWH Meter Request updated successfully.');
    }

    /** The SERIV number is filled in by the warehouse once the request is liquidated. */
    public function assignSeriv(AssignSerivNumberRequest $request, KwhMeterRequest $kwhMeterRequest)
    {
        if (! $kwhMeterRequest->is_liquidated) {
            return redirect()->route('kwh-meter-request.show', $kwhMeterRequest)->withError('The SERIV number can only be set once the request is liquidated.');
        }

        $kwhMeterRequest->update(['seriv_number' => $request->validated('seriv_number')]);

        return redirect()->route('kwh-meter-request.show', $kwhMeterRequest)->withSuccess('SERIV number assigned successfully.');
    }

    public function destroy(KwhMeterRequest $kwhMeterRequest)
    {
        $refusal = match (true) {
            $kwhMeterRequest->is_liquidated => 'Cannot delete a liquidated request.',
            $kwhMeterRequest->approved_at !== null => 'Cannot delete an approved request.',
            $kwhMeterRequest->kwhMeterRequestSerialNumbers()->exists() => 'Cannot delete a request with assigned meters.',
            default => null,
        };

        if ($refusal !== null) {
            return redirect()->route('kwh-meter-request.index')->withError($refusal);
        }

        DB::transaction(function () use ($kwhMeterRequest) {
            $this->kwhMeterRequestPendingService->removeAll($kwhMeterRequest);
            $kwhMeterRequest->delete();
        });

        return redirect()->route('kwh-meter-request.index')->withSuccess('KWH Meter Request deleted successfully.');
    }

    public function liquidate(LiquidateKwhMeterRequestRequest $request, KwhMeterRequest $kwhMeterRequest)
    {
        $refusal = match (true) {
            $kwhMeterRequest->is_liquidated => 'This request has already been liquidated.',
            $kwhMeterRequest->approved_at === null => 'This request must be approved before liquidation.',
            ! $kwhMeterRequest->isLiquidationReady() => 'This request is not yet ready for liquidation. All its meters must be liquidated first.',
            $this->kwhMeterRequestPendingService->hasWaitingLiquidation($kwhMeterRequest) => 'Liquidation is already pending approval for this request.',
            default => null,
        };

        if ($refusal !== null) {
            return redirect()->route('kwh-meter-request.index')->withError($refusal);
        }

        DB::transaction(function () use ($request, $kwhMeterRequest) {
            $kwhMeterRequest->update([
                'liquidated_at' => now(),
                'checked_by' => $request->validated('checked_by'),
                'audited_by' => $request->validated('audited_by'),
                'approved_liquidation_by' => $request->validated('approved_by_liquidation'),
                'liquidation_remarks' => $request->validated('liquidation_remarks'),
            ]);

            $this->kwhMeterRequestPendingService->liquidationSubmitted($kwhMeterRequest);
        });

        return redirect()->route('kwh-meter-request.index')->withSuccess("{$kwhMeterRequest->control_no} was sent for liquidation approval.");
    }

    public function generateKwhMeterReport()
    {
        return view('power_house.warehousing.kwh_meter_request.report', ['users' => $this->selectableUsers()]);
    }

    public function KwhMeterPdfReport(KwhMeterRequestReportRequest $request)
    {
        $dateFrom = Carbon::parse($request->validated('date_from'))->startOfDay();
        $dateTo = Carbon::parse($request->validated('date_to'))->endOfDay();
        $requisitionerId = (int) $request->validated('requesitioner');

        $assignments = KwhMeterRequestSerialNumber::with(['kwhMeterRequest', 'meter', 'changeMeterRequest'])
            ->whereHas('kwhMeterRequest', fn ($query) => $query
                ->where('user_id', $requisitionerId)
                ->whereBetween('created_at', [$dateFrom, $dateTo]))
            ->orderByDesc('id')
            ->get();

        $requisitioner = User::with('employee')->find($requisitionerId);

        $pdf = PDF::loadView('power_house.warehousing.kwh_meter_request.pdf_report', compact('assignments', 'requisitioner'));
        $pdf->setPaper('legal', 'landscape');

        return $pdf->stream();
    }

    /** Everyone except change meter contractors, as [id => name]. */
    private function selectableUsers()
    {
        return User::whereDoesntHave('roles', fn ($query) => $query->where('name', 'CM Contractors'))
            ->orderBy('name')
            ->pluck('name', 'id');
    }
}
