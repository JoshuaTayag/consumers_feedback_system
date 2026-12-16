<?php

namespace App\Http\Controllers\Meter;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Meter\Concerns\RunsMeterAssignmentActions;
use App\Http\Requests\Meter\AssignMeterRequest;
use App\Http\Requests\Meter\CheckMeterNumberRequest;
use App\Models\ChangeMeterRequest;
use App\Models\KwhMeterRequest;
use App\Models\Meter;
use App\Services\Meter\MeterAssignmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Assign, Return and Make Available on the Meters page, and the lists the assign popup loads. */
class MeterAssignmentController extends Controller
{
    use RunsMeterAssignmentActions;

    public function __construct(private readonly MeterAssignmentService $meterAssignmentService)
    {
        $this->middleware('permission:kwh-meter-assign');
    }

    public function assign(AssignMeterRequest $request, Meter $meter): JsonResponse
    {
        return $this->runAssignmentAction(
            fn () => $this->meterAssignmentService->assign($meter, $request->validated())->load('meterType')->toArray(),
            'Meter assigned.',
            'The meter could not be assigned.',
        );
    }

    public function returnMeter(Meter $meter): JsonResponse
    {
        return $this->runAssignmentAction(
            fn () => $this->meterAssignmentService->returnMeter($meter)->load('meterType')->toArray(),
            'Meter returned. It is available again.',
            'The meter could not be returned.',
        );
    }

    public function makeAvailable(Meter $meter): JsonResponse
    {
        return $this->runAssignmentAction(
            fn () => $this->meterAssignmentService->makeAvailable($meter)->load('meterType')->toArray(),
            'Meter is available again.',
            'The meter could not be made available.',
        );
    }

    /** Pending change meter requests that still need a meter of this meter's type (and are not taking one from a kWh request). */
    public function changeMeterRequests(Request $request): JsonResponse
    {
        $meter = Meter::find($request->integer('meter_id'));

        $changeMeterRequests = ChangeMeterRequest::query()
            ->whereNull('status')
            ->whereNull('kwh_meter_request_id')
            ->whereNull('new_meter_no')
            ->whereNotExists(fn ($query) => $query->selectRaw('1')
                ->from('meters')
                ->whereColumn('meters.control_no', 'change_meter_requests.control_no')
                ->whereNull('meters.deleted_at'))
            ->when($meter, fn (Builder $query) => $query->where('type_of_meter', $meter->meter_type_id))
            ->orderByDesc('control_no')
            ->get(['id', 'control_no', 'first_name', 'last_name', 'account_number']);

        return response()->json([
            'success' => true,
            'data' => $changeMeterRequests->map(fn (ChangeMeterRequest $changeMeterRequest) => [
                'control_no' => $changeMeterRequest->control_no,
                'label' => trim("{$changeMeterRequest->control_no} - {$changeMeterRequest->first_name} {$changeMeterRequest->last_name}"),
                'account_number' => $changeMeterRequest->account_number,
            ]),
        ]);
    }

    /** Approved, open kWh meter requests for this meter's type that still need meters. */
    public function kwhMeterRequests(Request $request): JsonResponse
    {
        $meter = Meter::find($request->integer('meter_id'));

        $kwhMeterRequests = KwhMeterRequest::with(['user:id,name', 'meterType:id,meter_code'])
            ->withCount('activeMeterAssignments')
            ->whereNotNull('approved_at')
            ->whereNull('disapproved_at')
            ->where('is_liquidated', false)
            ->when($meter, fn (Builder $query) => $query->where('meter_code_id', $meter->meter_type_id))
            ->orderByDesc('id')
            ->get()
            ->filter(fn (KwhMeterRequest $kwhMeterRequest) => $kwhMeterRequest->active_meter_assignments_count < $kwhMeterRequest->quantity)
            ->values();

        return response()->json([
            'success' => true,
            'data' => $kwhMeterRequests->map(fn (KwhMeterRequest $kwhMeterRequest) => [
                'id' => $kwhMeterRequest->id,
                'label' => sprintf(
                    '%s - %s - %s - %d of %d assigned',
                    $kwhMeterRequest->control_no,
                    $kwhMeterRequest->user?->name ?? 'Unknown requester',
                    $kwhMeterRequest->meterType?->meter_code ?? 'N/A',
                    $kwhMeterRequest->active_meter_assignments_count,
                    $kwhMeterRequest->quantity,
                ),
                'remaining' => $kwhMeterRequest->quantity - $kwhMeterRequest->active_meter_assignments_count,
            ]),
        ]);
    }

    /** New Connection: the control no. must not already be on another meter. */
    public function validateControlNumber(CheckMeterNumberRequest $request): JsonResponse
    {
        $controlNo = trim((string) $request->validated('control_no'));

        if ($controlNo === '') {
            return response()->json(['valid' => true, 'message' => '']);
        }

        $otherMeter = Meter::where('control_no', $controlNo)
            ->when($request->validated('meter_id'), fn (Builder $query, $meterId) => $query->whereKeyNot($meterId))
            ->first();

        return response()->json($otherMeter
            ? ['valid' => false, 'message' => "Control number {$controlNo} is already on another meter (serial no. {$otherMeter->serial_number})."]
            : ['valid' => true, 'message' => 'Control number is available.']);
    }
}
