<?php

namespace App\Http\Controllers\Meter;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Meter\Concerns\RunsMeterAssignmentActions;
use App\Http\Requests\Meter\MassAssignMeterRequest;
use App\Models\KwhMeterRequest;
use App\Models\KwhMeterRequestSerialNumber;
use App\Models\User;
use App\Services\Meter\MeterAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Scan many meters onto one kWh meter request. */
class MeterMassAssignmentController extends Controller
{
    use RunsMeterAssignmentActions;

    public function __construct(private readonly MeterAssignmentService $meterAssignmentService)
    {
        $this->middleware('permission:kwh-meter-assign');
    }

    public function index()
    {
        $kwhMeterRequests = KwhMeterRequest::with(['user:id,name', 'meterType'])
            ->withCount('activeMeterAssignments')
            ->whereNotNull('approved_at')
            ->whereNull('disapproved_at')
            ->where('is_liquidated', false)
            ->whereHas('meterType')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (KwhMeterRequest $kwhMeterRequest) => $kwhMeterRequest->active_meter_assignments_count < $kwhMeterRequest->quantity)
            ->values();

        return view('power_house.warehousing.data_management.meters.mass_assignment.index', [
            'kwhMeterRequests' => $kwhMeterRequests,
            'withdrawers' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function assign(MassAssignMeterRequest $request): JsonResponse
    {
        $kwhMeterRequest = KwhMeterRequest::findOrFail($request->validated('kwh_meter_request_id'));

        return $this->runAssignmentAction(
            function () use ($request, $kwhMeterRequest) {
                $meter = $this->meterAssignmentService->assignBySerialNumber(
                    $kwhMeterRequest,
                    trim($request->validated('serial_number')),
                    (int) $request->validated('withdrawn_by'),
                );

                return ['meter_serial' => $meter->serial_number] + $this->progress($kwhMeterRequest);
            },
            'Meter assigned.',
            'The meter could not be assigned.',
        );
    }

    public function assignedMeters(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kwh_meter_request_id' => ['required', 'integer', Rule::exists('kwh_meter_requests', 'id')],
        ]);

        $assignments = KwhMeterRequestSerialNumber::active()
            ->with('meter.meterType')
            ->where('kwh_meter_request_id', $validated['kwh_meter_request_id'])
            ->latest('id')
            ->get()
            ->map(fn (KwhMeterRequestSerialNumber $assignment) => [
                'id' => $assignment->id,
                'serial_number' => $assignment->meter?->serial_number ?? 'Deleted meter',
                'erc_seal' => $assignment->meter?->erc_seal_number,
                'leyeco_seal' => $assignment->meter?->leyeco_seal_number,
                'meter_type' => $assignment->meter?->meterType?->meter_code,
                'is_on_change_meter_request' => $assignment->change_meter_request_id !== null,
                'assigned_at' => $assignment->created_at?->format('M d, Y h:i A'),
            ]);

        return response()->json(['success' => true, 'data' => $assignments]);
    }

    public function remove(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'assignment_id' => ['required', 'integer', Rule::exists('kwh_meter_request_serial_numbers', 'id')->whereNull('deleted_at')->whereNull('returned_at')],
        ]);
        $assignment = KwhMeterRequestSerialNumber::findOrFail($validated['assignment_id']);

        return $this->runAssignmentAction(
            function () use ($assignment) {
                $this->meterAssignmentService->removeKwhAssignment($assignment);

                return $this->progress($assignment->kwhMeterRequest()->firstOrFail());
            },
            'Meter removed from the request. It is available again.',
            'The meter could not be removed.',
        );
    }

    private function progress(KwhMeterRequest $kwhMeterRequest): array
    {
        $assignedCount = $kwhMeterRequest->activeMeterAssignments()->count();
        $remainingCount = max(0, $kwhMeterRequest->quantity - $assignedCount);

        return [
            'assigned_count' => $assignedCount,
            'remaining_count' => $remainingCount,
            'quantity' => (int) $kwhMeterRequest->quantity,
            'is_complete' => $remainingCount === 0,
        ];
    }
}
