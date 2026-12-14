<?php

namespace App\Http\Controllers\API;

use App\Exceptions\ChangeMeter\ConsumerSignatureNotSaved;
use App\Http\Controllers\Controller;
use App\Models\ChangeMeterRequest;
use App\Models\ChangeMeterRequestContractor;
use App\Models\DataManagement\KwhMeterDamageCauseType;
use App\Services\ChangeMeter\ChangeMeterPostingService;
use App\Services\ChangeMeterService;
use App\Services\SignatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ChangeMeterApiController extends Controller
{
    protected $changeMeterService;

    protected $signatureService;

    public function __construct(ChangeMeterService $changeMeterService, SignatureService $signatureService)
    {
        $this->changeMeterService = $changeMeterService;
        $this->signatureService = $signatureService;
    }

    public function fetchChangeMeterDataPerContractor(Request $request)
    {
        $contractorId = auth()->user()->change_meter_contractor->id;

        // Fetch change meter requests for the given contractor
        $changeMeterRequests = ChangeMeterRequest::select('last_name', 'first_name', 'middle_name', 'id', 'control_no', 'contact_no', 'sitio', 'barangay_id', 'municipality_id', 'account_number', 'consumer_type', 'remarks', 'old_meter_no', 'new_meter_no', 'care_of', 'location', 'meter_or_number')
            ->with('municipality', 'barangay', 'assignedMeter.meterType')
            ->where('crew', $contractorId)
            ->where('status', '3') // Fetch only dispatched requests
            ->orderBy('barangay_id')
            ->orderBy('municipality_id')
            ->orderBy('dispatched_date')
            ->get()
            ->map(function ($request) {
                return [
                    'cm_id' => $request->id,
                    'control_no' => $request->control_no,
                    'account_no' => substr($request->account_number, 0, 2).'-'.substr($request->account_number, 2, 4).'-'.substr($request->account_number, 6, 4),
                    'full_name' => $request->full_name,
                    'contact_no' => $request->contact_no,
                    'address' => $request->sitio.', '.$request->barangay->barangay_name.', '.$request->municipality->municipality_name,
                    'consumer_type' => $request->consumer_type,
                    'meter_or' => $request->meter_or_number,
                    'remarks' => $request->remarks,
                    'land_mark' => $request->location,
                    'old_meter_no' => $request->old_meter_no,
                    'care_of' => $request->care_of,
                    'barangay_id' => $request->barangay_id,
                    'municipality_id' => $request->municipality_id,
                    'assigned_meter' => $request->assignedMeter ? [
                        'serial_number' => $request->assignedMeter->serial_number,
                        'leyeco_seal_number' => $request->assignedMeter->leyeco_seal_number,
                        'erc_seal_number' => $request->assignedMeter->erc_seal_number,
                        'meter_brand' => $request->assignedMeter->meterType ? $request->assignedMeter->meterType->meter_brand : null,
                        'meter_code' => $request->assignedMeter->meterType ? $request->assignedMeter->meterType->meter_code : null,
                    ] : null,
                ];
            });

        $summaryPerBarangay = $changeMeterRequests->groupBy('barangay_id')->map(function ($group) {
            return [
                'municipality_name' => $group->first()['address'] ? explode(', ', $group->first()['address'])[2] : null,
                'barangay_name' => $group->first()['address'] ? explode(', ', $group->first()['address'])[1] : null,
                'serial_numbers' => $group->pluck('assigned_meter.serial_number')->filter()->values(),
                'total_requests' => $group->count(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $changeMeterRequests,
            'summary_per_barangay' => $summaryPerBarangay,
        ]);
    }

    public function fetchFilteredChangeMeterDataPerContractor(Request $request)
    {
        $contractorId = auth()->user()->change_meter_contractor->id;

        // Fetch change meter requests for the given contractor
        $changeMeterRequests = ChangeMeterRequest::select('last_name', 'first_name', 'middle_name', 'id', 'control_no', 'contact_no', 'sitio', 'barangay_id', 'municipality_id', 'account_number', 'consumer_type', 'remarks', 'old_meter_no', 'new_meter_no', 'care_of', 'location', 'meter_or_number')
            ->with('municipality', 'barangay', 'assignedMeter.meterType')
            ->where('crew', $contractorId)
            ->where('status', '3') // Fetch only dispatched requests
            ->orderBy('municipality_id')
            ->orderBy('dispatched_date')
            ->get()
            ->map(function ($request) {
                return [
                    'cm_id' => $request->id,
                    'control_no' => $request->control_no,
                    'account_no' => substr($request->account_number, 0, 2).'-'.substr($request->account_number, 2, 4).'-'.substr($request->account_number, 6, 4),
                    'full_name' => $request->full_name,
                    'contact_no' => $request->contact_no,
                    'address' => $request->sitio.', '.$request->barangay->barangay_name.', '.$request->municipality->municipality_name,
                    'consumer_type' => $request->consumer_type,
                    'meter_or' => $request->meter_or_number,
                    'remarks' => $request->remarks,
                    'land_mark' => $request->location,
                    'old_meter_no' => $request->old_meter_no,
                    'care_of' => $request->care_of,
                    'assigned_meter' => $request->assignedMeter ? [
                        'serial_number' => $request->assignedMeter->serial_number,
                        'leyeco_seal_number' => $request->assignedMeter->leyeco_seal_number,
                        'erc_seal_number' => $request->assignedMeter->erc_seal_number,
                        'meter_brand' => $request->assignedMeter->meterType ? $request->assignedMeter->meterType->meter_brand : null,
                        'meter_code' => $request->assignedMeter->meterType ? $request->assignedMeter->meterType->meter_code : null,
                    ] : null,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $changeMeterRequests,
        ]);
    }

    public function meterPosting(Request $request, ChangeMeterPostingService $postingService)
    {
        $this->validateMeterPostingRequest($request);

        $existingRequest = ChangeMeterRequest::findOrFail($request->cm_id);

        if ($response = $this->checkAlreadyActed($existingRequest)) {
            return $response;
        }

        if ($response = $this->checkCrewAuthorization($existingRequest)) {
            return $response;
        }

        if ($response = $this->checkMeterNumberUniqueness($request)) {
            return $response;
        }

        if ($response = $this->checkSealNumberUniqueness($request)) {
            return $response;
        }

        if ($response = $this->checkErcSealUniqueness($request)) {
            return $response;
        }

        try {
            $postingService->post($existingRequest, [
                'status' => (int) $request->status,
                'date_acted' => $request->date_acted,
                'time' => $request->time,
                'meter_no' => $request->meter_no,
                'seal_no' => $request->seal_no,
                'erc_seal' => $request->erc_seal,
                'care_of' => $request->care_of,
                'last_reading' => $request->last_reading,
                'reading_initial' => $request->reading_initial,
                'crew' => auth()->user()->change_meter_contractor->id,
                'damage_cause' => $request->damage_cause,
                'crew_remarks' => $request->crew_remarks,
                'email' => $request->email,
                'consumer_position' => $request->consumer_position,
            ], fn () => $this->storeConsumerSignature($request));
        } catch (ConsumerSignatureNotSaved $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to save consumer signature: '.$exception->getMessage(),
            ], 400);
        } catch (\Throwable $exception) {
            Log::error('Mobile change meter posting failed', ['change_meter_request_id' => $existingRequest->id, 'error' => $exception->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Error posting meter: '.$exception->getMessage(),
            ], 500);
        }

        $existingRequest->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Meter posting successful!',
            'data' => [
                'control_no' => $existingRequest->control_no,
                'account_number' => $existingRequest->account_number,
                'new_meter_no' => $existingRequest->new_meter_no,
                'status' => $existingRequest->status,
                'date_time_acted' => $existingRequest->date_time_acted,
                'consumer_signature_collected' => $this->signatureService->hasConsumerSignature($request->cm_id),
            ],
        ], 200);
    }

    public function transferChangeMeterRequest(Request $request)
    {
        // Validation
        $request->validate([
            'cm_id' => 'required|exists:change_meter_requests,id',
            'new_crew_id' => 'required|integer',
        ]);

        $crew = ChangeMeterRequestContractor::find($request->new_crew_id);
        if (! $crew) {
            return response()->json([
                'success' => false,
                'message' => 'The specified crew does not exist.',
            ], 404);
        }

        // Check if the request crew is different from the logged-in user (ensure integer comparison)
        if ((int) $request->new_crew_id == (int) auth()->user()->change_meter_contractor->id) {
            return response()->json([
                'success' => false,
                'message' => 'The new crew must be different from the current crew.',
            ], 400);
        }

        // Check if the change meter crew is from the logged-in user (ensure integer comparison)
        $changeMeterRequest = ChangeMeterRequest::find($request->cm_id);
        if ((int) $changeMeterRequest->crew != (int) auth()->user()->change_meter_contractor->id) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to transfer this request.',
            ], 403);
        }

        $result = $this->changeMeterService->transferChangeMeterRequest(
            $request->cm_id,
            $request->new_crew_id
        );

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'data' => $result['data'],
            ], 200);
        } else {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 500);
        }
    }

    public function fetchChangeMeterRequestContractors(Request $request)
    {
        $team_leader_id = auth()->user()->change_meter_contractor->team_leader_id;

        try {
            $contractors = ChangeMeterRequestContractor::select('id', 'first_name', 'last_name')
                ->orderBy('first_name', 'asc')
                ->whereNotNull('user_id')
                ->where('team_leader_id', $team_leader_id)
                ->get()
                ->map(function ($contractor) {
                    return [
                        'id' => $contractor->id,
                        'full_name' => $contractor->first_name.' '.$contractor->last_name,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $contractors,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching contractors: '.$e->getMessage(),
            ], 500);
        }
    }

    public function fetchChangeMeterRequestHistory(Request $request)
    {
        try {
            $contractorId = auth()->user()->change_meter_contractor->id;

            $date_from = $request->input('date_from');
            $date_to = $request->input('date_to');
            $status = $request->input('status');

            // Fetch change meter request history for the given contractor
            $changeMeterRequests = ChangeMeterRequest::select('id', 'last_name', 'first_name', 'middle_name', 'control_no', 'contact_no', 'sitio', 'barangay_id', 'municipality_id', 'account_number', 'consumer_type', 'remarks', 'old_meter_no', 'new_meter_no', 'care_of', 'location', 'meter_or_number', 'date_time_acted', 'status')
                ->selectRaw("CONCAT(last_name, ', ', first_name, ' ', middle_name) as full_name")
                ->with('municipality', 'barangay', 'assignedMeter.meterType')
                ->where('crew', $contractorId)
                ->when($status !== null, function ($query) use ($status) {
                    return $query->where('status', $status);
                })
                ->orderBy('date_time_acted', 'desc')
                ->when($date_from && $date_to, function ($query) use ($date_from, $date_to) {
                    return $query->whereBetween('date_time_acted', [$date_from.' 00:00:00', $date_to.' 23:59:59']);
                })
                ->get()
                ->map(function ($request) {
                    return [
                        'cm_id' => $request->id,
                        'control_no' => $request->control_no,
                        'full_name' => $request->full_name,
                        'contact_no' => $request->contact_no,
                        'address' => $request->sitio.', '.$request->barangay->barangay_name.', '.$request->municipality->municipality_name,
                        'consumer_type' => $request->consumer_type,
                        'meter_or' => $request->meter_or_number,
                        'remarks' => $request->remarks,
                        'land_mark' => $request->location,
                        'old_meter_no' => $request->old_meter_no,
                        'new_meter_no' => $request->new_meter_no,
                        'date_time_acted' => $request->date_time_acted,
                        'status' => $request->status,
                        'account_no' => substr($request->account_number, 0, 2).'-'.substr($request->account_number, 2, 4).'-'.substr($request->account_number, 6, 4),
                        'assigned_meter' => $request->assignedMeter ? [
                            'serial_number' => $request->assignedMeter->serial_number,
                            'leyeco_seal_number' => $request->assignedMeter->leyeco_seal_number,
                            'erc_seal_number' => $request->assignedMeter->erc_seal_number,
                            'meter_brand' => $request->assignedMeter->meterType ? $request->assignedMeter->meterType->meter_brand : null,
                            'meter_code' => $request->assignedMeter->meterType ? $request->assignedMeter->meterType->meter_code : null,
                        ] : null,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $changeMeterRequests,
                'count_of_requests' => $changeMeterRequests->count(),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching change meter request history: '.$e->getMessage(),
            ], 500);
        }
    }

    public function fetchKwhMeterDamageCauses(Request $request)
    {
        try {
            $damageCauses = KwhMeterDamageCauseType::select('id', 'name')
                ->orderBy('name', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $damageCauses,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching KWH meter damage causes: '.$e->getMessage(),
            ], 500);
        }
    }

    private function validateMeterPostingRequest(Request $request): void
    {
        // Basic validation first
        $request->validate([
            'cm_id' => 'required|exists:change_meter_requests,id',
            'date_acted' => 'required|date',
            'time' => 'required|date_format:H:i',
            'crew' => 'required|integer',
            'status' => 'required|integer|in:1,2', // Only allow status 1 or 2
            'care_of' => 'nullable|string',
            'last_reading' => 'nullable|numeric',
            'reading_initial' => 'nullable|numeric',
            'require_consumer_signature' => 'boolean',
        ]);

        // Conditional validation based on status
        if ($request->status == 2) {
            // Status 2 (acted-completed) - require meter_no, seal_no, erc_seal
            $request->validate([
                'meter_no' => 'required|string',
                'seal_no' => 'required|string',
                'erc_seal' => 'required|string',
                'crew_remarks' => 'nullable|string',
                'email' => 'nullable|email',
                'damage_cause' => 'required|integer|exists:kwh_meter_damage_cause_types,id',
                'consumer_signature_data' => 'nullable|string', // Base64 encoded image
                'consumer_name' => 'required_with:consumer_signature_data|string|max:255',
                'consumer_position' => 'nullable|string|max:255',
                'latitude' => 'required_with:consumer_signature_data|numeric|between:-90,90',
                'longitude' => 'required_with:consumer_signature_data|numeric|between:-180,180',
                'gps_accuracy' => 'nullable|numeric',
            ]);
        } elseif ($request->status == 3) {
            // Status 3 (acted-not-completed) - these fields are optional
            $request->validate([
                'meter_no' => 'nullable|string',
                'seal_no' => 'nullable|string',
                'erc_seal' => 'nullable|string',
                'crew_remarks' => 'required|string',
                'damage_cause' => 'nullable',
            ]);
        }
    }

    private function checkAlreadyActed(ChangeMeterRequest $existingRequest)
    {
        if ($existingRequest->status == 2) {
            return response()->json([
                'success' => false,
                'message' => 'This meter request has already been acted upon and cannot be posted again.',
            ], 400);
        }

        return null;
    }

    private function checkCrewAuthorization(ChangeMeterRequest $existingRequest)
    {
        $loggedInCrewId = auth()->user()->change_meter_contractor->id;

        if ($existingRequest->crew != $loggedInCrewId) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to post this meter request.',
            ], 403);
        }

        return null;
    }

    private function checkMeterNumberUniqueness(Request $request)
    {
        if (! $request->meter_no) {
            return null;
        }

        $existingChangeMeterRequest = DB::table('change_meter_requests')
            ->where('new_meter_no', $request->meter_no)
            ->where('id', '!=', $request->cm_id) // Exclude current record
            ->where('status', '!=', 1) // exclude records that acted-notcompleted
            ->first();

        $existingPostedMeter = DB::table('posted_meters_history')
            ->where('new_meter_no', $request->meter_no)
            ->first();

        if ($existingChangeMeterRequest || $existingPostedMeter) {
            $control_no = $existingChangeMeterRequest ? $existingChangeMeterRequest->control_no : $existingPostedMeter->sco_no;

            return response()->json([
                'success' => false,
                'message' => 'Meter number already exists',
                'error_type' => 'meter_validation',
                'existing_control_no' => $control_no,
                'field' => 'meter_no',
            ], 422);
        }

        return null;
    }

    private function checkSealNumberUniqueness(Request $request)
    {
        if (! $request->seal_no) {
            return null;
        }

        $existingSeal = DB::table('posted_meters_history')
            ->where('leyeco_seal_no', $request->seal_no)
            ->first();

        if ($existingSeal) {
            return response()->json([
                'success' => false,
                'message' => 'Seal number already exists',
                'error_type' => 'seal_validation',
                'existing_control_no' => $existingSeal->sco_no,
                'field' => 'seal_no',
            ], 422);
        }

        return null;
    }

    private function checkErcSealUniqueness(Request $request)
    {
        if (! $request->erc_seal) {
            return null;
        }

        $existingErcSeal = DB::table('posted_meters_history')
            ->where('erc_seal_no', $request->erc_seal)
            ->first();

        if ($existingErcSeal) {
            return response()->json([
                'success' => false,
                'message' => 'ERC seal number already exists',
                'error_type' => 'erc_seal_validation',
                'existing_control_no' => $existingErcSeal->sco_no,
                'field' => 'erc_seal',
            ], 422);
        }

        return null;
    }

    /**
     * Save the consumer's signature as part of the posting (runs inside its transaction).
     *
     * @throws ConsumerSignatureNotSaved
     */
    private function storeConsumerSignature(Request $request): void
    {
        if (! $request->consumer_signature_data || ! $request->consumer_name) {
            return;
        }

        $signatureResult = $this->signatureService->storeConsumerSignature(
            $request->cm_id,
            $request->consumer_signature_data,
            $request->consumer_name,
            $request->latitude,
            $request->longitude,
            [
                'position' => $request->consumer_position ?? 'Consumer',
                'device_info' => $request->header('User-Agent'),
                'collected_at' => now()->toISOString(),
                'accuracy' => $request->gps_accuracy,
            ]
        );

        if (! $signatureResult['success']) {
            throw new ConsumerSignatureNotSaved($signatureResult['message']);
        }
    }
}
