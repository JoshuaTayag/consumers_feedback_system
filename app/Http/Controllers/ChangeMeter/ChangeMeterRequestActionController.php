<?php

namespace App\Http\Controllers\ChangeMeter;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeMeter\AssignMeterToChangeMeterRequestRequest;
use App\Http\Requests\ChangeMeter\DispatchChangeMeterRequestRequest;
use App\Http\Requests\ChangeMeter\PostChangeMeterRequestRequest;
use App\Http\Requests\ChangeMeter\ResetChangeMeterRequestStatusRequest;
use App\Models\ChangeMeterRequest;
use App\Models\KwhMeterRequestSerialNumber;
use App\Models\Meter;
use App\Services\ChangeMeter\ChangeMeterPostingService;
use App\Services\ChangeMeter\ChangeMeterRequestNotifier;
use App\Services\ChangeMeter\ChangeMeterStatusResetService;
use App\Services\ChangeMeterService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * The steps after a change meter request is created: assign a meter, dispatch,
 * transfer to another crew, post the crew's action, and reset a completed posting.
 */
class ChangeMeterRequestActionController extends Controller
{
    public function __construct(private ChangeMeterRequestNotifier $notifier)
    {
        $this->middleware('permission:change-meter-request-assign', ['only' => ['assignMeter']]);
        $this->middleware('permission:change-meter-request-dispatch', ['only' => ['dispatchToCrew', 'transfer']]);
        $this->middleware('permission:change-meter-request-post', ['only' => ['post']]);
        $this->middleware('permission:change-meter-request-reset-status', ['only' => ['resetStatus']]);
    }

    public function assignMeter(AssignMeterToChangeMeterRequestRequest $request)
    {
        $changeMeterRequest = ChangeMeterRequest::findOrFail($request->validated('cm_id'));
        $meter = Meter::findOrFail($request->validated('new_meter_serial_no'));

        try {
            DB::transaction(function () use ($changeMeterRequest, $meter) {
                $changeMeterRequest->update(['new_meter_no' => $meter->serial_number]);

                $updatedSerialCount = KwhMeterRequestSerialNumber::active()->where('meter_id', $meter->id)
                    ->where('kwh_meter_request_id', $changeMeterRequest->kwh_meter_request_id)
                    ->update([
                        'change_meter_request_id' => $changeMeterRequest->id,
                        'status' => 0,
                        'action_status' => null,
                    ]);

                if ($updatedSerialCount === 0) {
                    throw new RuntimeException('No matching kWh meter serial number record found to update.');
                }

                $meter->update([
                    'control_type' => 'Change Meter',
                    'control_no' => $changeMeterRequest->control_no,
                    'account_number' => $changeMeterRequest->account_number,
                ]);
            });
        } catch (Throwable $exception) {
            Log::error('Assigning a meter to a change meter request failed', ['change_meter_request_id' => $changeMeterRequest->id, 'error' => $exception->getMessage()]);

            return back()->withError('The meter could not be assigned. It must belong to this request\'s kWh meter request. Please try again.');
        }

        return back()->withSuccess('Successfully Assigned Meter!');
    }

    public function dispatchToCrew(DispatchChangeMeterRequestRequest $request)
    {
        $changeMeterRequest = ChangeMeterRequest::findOrFail($request->validated('cm_id'));

        if (! $changeMeterRequest->isPending()) {
            return back()->withError('Only pending requests can be dispatched.');
        }

        $changeMeterRequest->update([
            'status' => ChangeMeterRequest::STATUS_DISPATCHED,
            'crew' => $request->crewId(),
            'dispatched_date' => now(),
        ]);

        $this->notifier->dispatched($changeMeterRequest);

        return back()->withSuccess('Successfully Dispatched!');
    }

    public function transfer(DispatchChangeMeterRequestRequest $request, ChangeMeterService $changeMeterService)
    {
        $changeMeterRequest = ChangeMeterRequest::findOrFail($request->validated('cm_id'));

        if (! $changeMeterRequest->isDispatched()) {
            return back()->withError('Only dispatched requests can be transferred.');
        }

        $transferResult = $changeMeterService->transferChangeMeterRequest($changeMeterRequest->id, $request->crewId());

        if (! $transferResult['success']) {
            Log::error('Transferring a change meter request failed', ['change_meter_request_id' => $changeMeterRequest->id, 'error' => $transferResult['message']]);

            return back()->withError('The transfer failed. Please try again.');
        }

        return back()->withSuccess($transferResult['message']);
    }

    public function post(PostChangeMeterRequestRequest $request, ChangeMeterPostingService $postingService)
    {
        $changeMeterRequest = ChangeMeterRequest::findOrFail($request->validated('cm_id'));

        if (! $changeMeterRequest->canBePosted()) {
            return back()->withError('This request is already ACTED - COMPLETED. Reset its status before posting it again.');
        }

        try {
            $postingService->post($changeMeterRequest, $request->postingDetails());
        } catch (Throwable $exception) {
            Log::error('Posting a change meter request failed', ['change_meter_request_id' => $changeMeterRequest->id, 'error' => $exception->getMessage()]);

            return back()->withError('Posting failed. Nothing was saved. Please try again.');
        }

        return back()->withSuccess('Successfully Posted!');
    }

    public function resetStatus(ResetChangeMeterRequestStatusRequest $request, string $id, ChangeMeterStatusResetService $statusResetService)
    {
        $changeMeterRequest = ChangeMeterRequest::findOrFail($id);

        if (! $changeMeterRequest->canResetStatus()) {
            return back()->withError('Only ACTED - COMPLETED requests can be reset.');
        }

        try {
            $statusResetService->reset($changeMeterRequest, $request->validated('reason'));
        } catch (Throwable $exception) {
            Log::error('Resetting a change meter request status failed', ['change_meter_request_id' => $changeMeterRequest->id, 'error' => $exception->getMessage()]);

            return back()->withError('The status could not be reset. Nothing was changed. Please try again.');
        }

        return back()->withSuccess('Change meter request status has been reset.');
    }
}
