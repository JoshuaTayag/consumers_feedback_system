<?php

namespace App\Http\Controllers\ChangeMeter;

use App\Http\Controllers\Controller;
use App\Models\ChangeMeterRequest;
use App\Models\KwhMeterRequest;
use App\Models\Meter;
use App\Support\ChangeMeterPermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * JSON lookups used by the change meter request forms.
 */
class ChangeMeterLookupController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:'.ChangeMeterPermissions::ANY_OR_SLIP_FORM, ['only' => ['accounts']]);
        $this->middleware('permission:'.ChangeMeterPermissions::ANY, ['except' => ['accounts']]);
    }

    /**
     * Consumer accounts for the account picker, leaving out accounts that already have
     * a pending or dispatched change meter request.
     */
    public function accounts(Request $request): JsonResponse
    {
        $searchTerm = (string) $request->input('search', '');

        $accounts = DB::table('Consumers Table')
            ->whereNotIn('Accnt No', function ($query) {
                $query->select('account_number')
                    ->from('change_meter_requests')
                    ->where(fn ($statusQuery) => $statusQuery->whereNull('status')->orWhere('status', 0)->orWhere('status', ChangeMeterRequest::STATUS_DISPATCHED))
                    ->whereNull('deleted_at')
                    ->distinct();
            })
            ->when($searchTerm !== '', fn ($query) => $query->where('Accnt No', 'like', '%'.$searchTerm.'%'))
            ->select('Accnt No as id', 'Name', 'Address', 'OR No', 'Date', 'Prev Reading', 'Serial No', 'Cons Type');

        return response()->json($accounts->paginate(10, ['*'], 'page', $request->input('page')));
    }

    public function kwhMeterRequestDetails(Request $request): JsonResponse
    {
        try {
            $kwhMeterRequest = KwhMeterRequest::with(['user', 'meterType'])->find($request->input('control_no'));

            if (! $kwhMeterRequest) {
                return response()->json(['success' => false, 'message' => 'KWH meter request not found']);
            }

            $meterType = $kwhMeterRequest->meterType;

            return response()->json([
                'success' => true,
                'data' => [
                    'requested_by' => $kwhMeterRequest->user?->name,
                    'meter_type' => $meterType ? $meterType->meter_brand.' - '.$meterType->meter_code : 'N/A',
                    'quantity' => $kwhMeterRequest->quantity,
                    'remaining' => $kwhMeterRequest->remaining_quantity,
                ],
            ]);
        } catch (Throwable $exception) {
            return $this->lookupFailed('KWH meter request details', $exception);
        }
    }

    /**
     * Meters of a kWh meter request that can still be assigned: not linked to a change meter
     * request yet, or linked to one that is pending or acted - not completed.
     */
    public function kwhMeterSerialNumbers(Request $request): JsonResponse
    {
        try {
            $kwhMeterRequest = KwhMeterRequest::find($request->input('control_no'));

            if (! $kwhMeterRequest) {
                return response()->json(['success' => false, 'message' => 'KWH meter request not found']);
            }

            $availableMeters = Meter::join('kwh_meter_request_serial_numbers', 'meters.id', '=', 'kwh_meter_request_serial_numbers.meter_id')
                ->leftJoin('change_meter_requests', 'kwh_meter_request_serial_numbers.change_meter_request_id', '=', 'change_meter_requests.id')
                ->where('kwh_meter_request_serial_numbers.kwh_meter_request_id', $kwhMeterRequest->id)
                ->whereNull('kwh_meter_request_serial_numbers.deleted_at')
                ->whereNull('kwh_meter_request_serial_numbers.returned_at')
                ->where(function ($query) {
                    $query
                        ->where(function ($linkedQuery) {
                            $linkedQuery->whereNotNull('kwh_meter_request_serial_numbers.change_meter_request_id')
                                ->where(fn ($statusQuery) => $statusQuery->where('change_meter_requests.status', ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED)->orWhereNull('change_meter_requests.status'))
                                ->where('kwh_meter_request_serial_numbers.action_status', false);
                        })
                        ->orWhere(fn ($unlinkedQuery) => $unlinkedQuery->whereNull('kwh_meter_request_serial_numbers.change_meter_request_id')->where('kwh_meter_request_serial_numbers.status', 0));
                })
                ->select('meters.id', 'meters.serial_number', 'meters.erc_seal_number', 'meters.leyeco_seal_number')
                ->get();

            return response()->json(['success' => true, 'data' => $availableMeters]);
        } catch (Throwable $exception) {
            return $this->lookupFailed('meter serial numbers', $exception);
        }
    }

    public function meterSealDetails(Request $request): JsonResponse
    {
        try {
            $meter = Meter::find($request->input('meter_id'));

            if (! $meter) {
                return response()->json(['success' => false, 'message' => 'Meter not found']);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'serial_number' => $meter->serial_number,
                    'erc_seal' => $meter->erc_seal_number,
                    'leyeco_seal' => $meter->leyeco_seal_number,
                ],
            ]);
        } catch (Throwable $exception) {
            return $this->lookupFailed('meter seal details', $exception);
        }
    }

    /**
     * Live check on the posting form: is this meter / L5 seal / ERC seal already posted?
     * Answers ['not_unique', control no.] or ['unique', null], as the form script expects.
     */
    public function checkPostingDuplicates(Request $request)
    {
        if ($request->filled('meter_no')) {
            $meterNumber = $request->input('meter_no');
            $changeMeterRequest = DB::table('change_meter_requests')->where('new_meter_no', $meterNumber)->first();
            $alreadyPosted = DB::table('posted_meters_history')->where('new_meter_no', $meterNumber)->exists();

            return $changeMeterRequest && $alreadyPosted ? ['not_unique', $changeMeterRequest->control_no] : ['unique', null];
        }

        foreach (['seal_no' => 'leyeco_seal_no', 'erc_seal' => 'erc_seal_no'] as $inputName => $historyColumn) {
            if ($request->filled($inputName)) {
                $postedMeter = DB::table('posted_meters_history')->where($historyColumn, $request->input($inputName))->first();

                return $postedMeter ? ['not_unique', $postedMeter->sco_no] : ['unique', null];
            }
        }

        return null;
    }

    private function lookupFailed(string $lookupName, Throwable $exception): JsonResponse
    {
        Log::error("Change meter lookup of {$lookupName} failed", ['error' => $exception->getMessage()]);

        return response()->json(['success' => false, 'message' => "Error fetching {$lookupName}. Please try again."]);
    }
}
