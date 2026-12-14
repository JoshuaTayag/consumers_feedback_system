<?php

namespace App\Http\Controllers;

use App\Models\ChangeMeterLeadContractor;
use App\Models\KwhMeterRequest;
use App\Models\KwhMeterRequestSerialNumber;
use App\Models\Meter;
use Illuminate\Http\Request;
use App\Models\ChangeMeterRequest;
use App\Models\ChangeMeterRequestContractor;
use App\Models\ChangeMeterRequestFees;
use App\Models\ChangeMeterRequestPostingHistory;
use App\Services\ChangeMeterService;
use App\Services\SignatureService;
use Illuminate\Support\Facades\DB;
use App\Helpers\Helper;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Support\Facades\Notification;
use App\Notifications\ChangeMeterCompletedNotification;
use Illuminate\Support\Facades\Log;
use App\Enums\SmsTemplate;
use App\Models\ConsumersTable;
use App\Services\M360SmsService;
use App\Services\SmsTemplateRenderer;
use App\Models\DataManagement\KwhMeterDamageCauseType;
use App\Models\Employee;
use App\Models\DataManagement\Feeder;
use App\Models\DataManagement\Area;
use App\Models\ChangeMeterRequestSlip;
use App\Services\ChangeMeter\ChangeMeterRequestNotifier;
use App\Services\ChangeMeter\HousewiringChangeMeterRecord;
use App\Support\MultiConnectionTransaction;
use Illuminate\Validation\Rule;
use Throwable;

class ChangeMeterRequestController extends Controller
{
  private const ANY_CHANGE_METER_PERMISSION = 'change-meter-request-list|change-meter-request-create|change-meter-request-edit|change-meter-request-delete|change-meter-request-dispatch|change-meter-request-assign|change-meter-request-post|change-meter-request-reset-status';

  private const FEE_FIELDS = ['membership', 'energy_deposit', 'conn_fee', 'xformer_rental', 'xformer_test', 'xformer_installation', 'xformer_removal', 'consumer_xfmr', 'consumer_pole', 'grounding_clamp', 'grounding_rod', 'meter_seal', 'hotline_clamp', 'meter_accessories', 'discredit_fee', 'calibration_fee', 'others', 'housewiring_kit', 'excess_conductor', 'conductor_duplex', 'circuit_breaker'];

  public function __construct(
    protected ChangeMeterService $changeMeterService,
    protected SignatureService $signatureService,
    private MultiConnectionTransaction $multiConnectionTransaction,
    private HousewiringChangeMeterRecord $housewiringRecord,
    private ChangeMeterRequestNotifier $notifier,
  ) {
    $this->middleware('permission:' . self::ANY_CHANGE_METER_PERMISSION, ['only' => [
      'index', 'show', 'view', 'search', 'printChangeMeterRequest', 'viewReport', 'generateReport',
      'getAuditLogs', 'exportAuditLogs', 'getKwhMeterRequestDetails', 'getKwhMeterSerialNumbers',
      'getMeterSealDetails', 'validateMeterPosting',
    ]]);
    // The CM Request Slip create/edit pages also look up accounts here.
    $this->middleware('permission:' . self::ANY_CHANGE_METER_PERMISSION . '|change-meter-request-slip-create|change-meter-request-slip-edit', ['only' => ['getAccountDetails']]);
    $this->middleware('permission:change-meter-request-create', ['only' => ['create', 'store']]);
    $this->middleware('permission:change-meter-request-edit', ['only' => ['edit', 'update']]);
    $this->middleware('permission:change-meter-request-delete', ['only' => ['destroy']]);
    $this->middleware('permission:change-meter-request-dispatch', ['only' => ['cmDispatched', 'cmTransferOfDispatching']]);
    $this->middleware('permission:change-meter-request-assign', ['only' => ['cmAssignMeter']]);
    $this->middleware('permission:change-meter-request-post', ['only' => ['meterPosting']]);
    $this->middleware('permission:change-meter-request-reset-status', ['only' => ['resetStatus']]);
  }

  /**
   * Display a listing of the resource.
   */
  public function index()
  {
    $cm_requests = ChangeMeterRequest::with('municipality', 'barangay', 'assignedMeter')->orderBy('id', 'desc')->paginate(9)->withQueryString();
    $ref_employees = ChangeMeterRequestContractor::with('teamLeadContractor')
      ->where('status', 1)
      ->orderBy('first_name', 'ASC')
      ->get()
      ->map(function ($contractor) {
        $fullName = $contractor->first_name . ', ' . $contractor->last_name;
        if ($contractor->teamLeadContractor && $contractor->teamLeadContractor->contractor_team_leader_full_name) {
          $fullName .= ' (' . $contractor->teamLeadContractor->contractor_team_leader_full_name . ')';
        }
        return [
          'id' => $contractor->id,
          'full_name' => $fullName,
        ];
      });
    $change_meter_status_count = $this->getStatusCountsArray();
    $meter_damage_causes = KwhMeterDamageCauseType::pluck('name', 'id');
    return view('service_connect_order.change_meter.index', compact('cm_requests', 'ref_employees', 'change_meter_status_count', 'meter_damage_causes'));
  }

  /**
   * Show the form for creating a new resource.
   */
  public function create()
  {
    $municipalities = DB::table('municipalities')->select('*')->orderBy('municipality_name', 'asc')->get();

    $consumer_types = DB::connection('sqlSrvHousewiring')->table('consumer_types')->select('*')->orderBy('name_type', 'asc')->get();

    $occupancy_types = DB::connection('sqlSrvHousewiring')->table('occupancy_types')->select('*')->orderBy('occupancy_name', 'asc')->get();

    // Get meter types with available meter counts using service
    $type_of_meters = $this->changeMeterService->getMeterTypesWithAvailability();

    // fetch all meter requests with approved_at and have available quantity
    $kwh_meter_requests = $this->getAvailableKwhMeterRequests();

    $areas = Area::with('feeders:id,area_id,feeder_name')->orderBy('id')->get();

    return view('service_connect_order.change_meter.create_cm_request')->with(compact('municipalities', 'consumer_types', 'occupancy_types', 'type_of_meters', 'kwh_meter_requests', 'areas'));
  }

  /**
   * Store a newly created resource in storage.
   */
  public function store(Request $request)
  {
    $this->validate($request, [
      'electric_service_detail' => ['required', 'string', 'max:255'],
      'first_name' => ['required', 'string', 'max:255'],
      'last_name' => ['required', 'string', 'max:255'],
      'area_id' => ['required', 'exists:areas,id'],
      'feeder_id' => ['required', 'exists:feeders,id,area_id,' . $request->area_id],
      'barangay' => ['required'],
      'municipality' => ['required'],
      'contact_no' => ['nullable', 'regex:/^((09))[0-9]{9}/', 'digits:11'],
      'membership_or' => ['nullable'],
      'email' => ['nullable', 'email', 'max:255'],
      'process_date' => ['required'],
      'meter_no' => ['nullable', Rule::unique('sqlSrvHousewiring.Service Connect Table', 'MeterNo')],
      'request_slip_id' => ['nullable', 'integer'],
    ]);

    $unfinishedRequest = ChangeMeterRequest::notYetActed()
      ->where('account_number', $request->electric_service_detail)
      ->first();

    if ($unfinishedRequest) {
      return redirect(route('indexCM'))->withWarning('This account has pending request! </br> Control No:' . $unfinishedRequest->control_no);
    }

    $requestSlip = null;
    if ($request->filled('request_slip_id')) {
      $requestSlip = ChangeMeterRequestSlip::find($request->request_slip_id);

      if (! $requestSlip || ! $requestSlip->canBeChanged()) {
        return redirect(route('change-meter-request-slip.index'))->withError('This slip is no longer pending, so it cannot be accepted.');
      }
    }

    try {
      $changeMeterRequest = $this->multiConnectionTransaction->run([null, 'sqlSrvHousewiring'], function () use ($request, $requestSlip) {
        $kwhMeterRequest = KwhMeterRequest::find($request->kwh_meter_request_control_no);

        $changeMeterRequest = ChangeMeterRequest::create([
          'control_no' => Helper::IDGeneratorChangeMeter(new ChangeMeterRequest(), 'control_no', 5, date('y'), 'CM'),
          'first_name' => $request->first_name,
          'middle_name' => null,
          'last_name' => $request->last_name,
          'contact_no' => $request->contact_no,
          'area_id' => $request->area_id,
          'municipality_id' => $request->municipality,
          'barangay_id' => $request->barangay,
          'sitio' => $request->sitio,
          'account_number' => $request->electric_service_detail,
          'care_of' => $request->care_of,
          'feeder_id' => $request->feeder_id,
          'membership_or' => $request->membership_or,
          'consumer_type' => $request->consumer_type ?: 'N/A',
          'old_meter_no' => $request->old_meter,
          'meter_or_number' => $request->meter_or_no,
          'meter_or_date' => null,
          'new_meter_no' => null,
          'type_of_meter' => $kwhMeterRequest->meter_code_id ?? null,
          'last_reading' => $request->last_reading,
          'initial_reading' => $request->reading_initial,
          'remarks' => $request->remarks,
          'location' => $request->location,
          'crew' => null,
          'date_time_acted' => null,
          'status' => null,
          'damage_cause' => null,
          'crew_remarks' => null,
          'created_by' => Auth::id(),
          'created_at' => Carbon::today(),
          'process_date' => $request->process_date,
          'kwh_meter_request_id' => $request->kwh_meter_request_control_no,
          'email' => $request->email,
        ]);

        if ($requestSlip) {
          $requestSlip->forceFill([
            'status' => ChangeMeterRequestSlip::STATUS_ACCEPTED,
            'change_meter_request_id' => $changeMeterRequest->id,
          ])->save();
        }

        $this->syncFees($changeMeterRequest, $request);
        $this->housewiringRecord->sync($changeMeterRequest, $this->housewiringDetails($request));

        return $changeMeterRequest;
      });
    } catch (Throwable $exception) {
      Log::error('Creating a change meter request failed', ['error' => $exception->getMessage()]);

      return back()->withInput()->withError('The change meter request could not be saved. Nothing was changed. Please try again.');
    }

    $this->notifier->requestReceived($changeMeterRequest);

    $successMessage = 'Record Successfully Created! </br> SCO No:' . $changeMeterRequest->control_no;

    if ($requestSlip) {
      return redirect(route('change-meter-request-slip.index'))->withSuccess($successMessage);
    }

    return redirect(route('indexCM'))->withSuccess($successMessage);
  }

  /**
   * Create, update or remove the request's fees from the schedule of fees inputs.
   * A fee left out of the request is kept as it is.
   */
  private function syncFees(ChangeMeterRequest $changeMeterRequest, Request $request): void
  {
    $existingFees = $changeMeterRequest->cmr_fees()->get()->keyBy('fees');

    foreach (self::FEE_FIELDS as $feeField) {
      $newAmount = $request->input($feeField);
      $existingFee = $existingFees->get($feeField);

      if ($newAmount > 0) {
        if (! $existingFee) {
          ChangeMeterRequestFees::create([
            'cm_control_no' => $changeMeterRequest->id,
            'fees' => $feeField,
            'amount' => $newAmount,
          ]);
        } elseif ($existingFee->amount != $newAmount) {
          $existingFee->update(['amount' => $newAmount]);
        }
      } elseif ($existingFee && $newAmount !== null) {
        $existingFee->delete();
      }
    }
  }

  /**
   * Values for the legacy Housewiring record that are not stored on the change meter request.
   */
  private function housewiringDetails(Request $request): array
  {
    return [
      'consumer_type' => $request->consumer_type,
      'meter_no' => $request->meter_no,
      'process_date' => $request->process_date,
      'log_name' => Auth::user()->name,
    ];
  }

  /**
   * Display the specified resource.
   */
  public function show(string $id)
  {
    return redirect()->route('viewCM', $id);
  }

  /**
   * Show the form for editing the specified resource.
   */
  public function edit(string $id)
  {
    $change_meter_request = ChangeMeterRequest::with('cmr_fees', 'kwhMeterRequestSerialNumbers.meter.meterType')->findOrFail($id);
    if (! $change_meter_request->isEditable()) {
      return redirect(route('indexCM'))->withWarning('Only pending requests without an assigned meter can be updated.');
    } else {
      $barangays = DB::connection('sqlSrvMembership')->table('Barangay Table')->select('*')->orderBy('Brgy', 'asc')->get();

      $municipalities = DB::table('municipalities')->select('*')->orderBy('municipality_name', 'asc')->get();

      $consumer_types = DB::connection('sqlSrvHousewiring')->table('consumer_types')->select('*')->orderBy('name_type', 'asc')->get();

      $occupancy_types = DB::connection('sqlSrvHousewiring')->table('occupancy_types')->select('*')->orderBy('occupancy_name', 'asc')->get();

      // fetch all meter requests with approved_at and have available serials
      $kwh_meter_requests = $this->getAvailableKwhMeterRequests($id);

      // Get meter types with available meter counts using service (exclude current request)
      $type_of_meters = $this->changeMeterService->getMeterTypesWithAvailability($id, null);

      $areas = Area::with('feeders:id,area_id,feeder_name')->orderBy('id')->get();

      return view('service_connect_order.change_meter.edit_cm_request')->with(compact('change_meter_request', 'barangays', 'municipalities', 'consumer_types', 'occupancy_types', 'type_of_meters', 'kwh_meter_requests', 'areas'));
    }
  }

  /**
   * Update the specified resource in storage.
   */
  public function update(Request $request, string $id)
  {
    $changeMeterRequest = ChangeMeterRequest::findOrFail($id);

    if (! $changeMeterRequest->isEditable()) {
      return redirect(route('indexCM'))->withWarning('Only pending requests without an assigned meter can be updated.');
    }

    $this->validate($request, [
      'first_name' => ['required', 'string', 'max:255'],
      'last_name' => ['required', 'string', 'max:255'],
      'area_id' => ['required', 'exists:areas,id'],
      'feeder_id' => ['required', 'exists:feeders,id,area_id,' . $request->area_id],
      'barangay' => ['required'],
      'municipality' => ['required'],
      'contact_no' => ['nullable', 'regex:/^((09))[0-9]{9}/', 'digits:11'],
      'membership_or' => ['nullable'],
      'email' => ['nullable', 'email', 'max:255'],
      'consumer_type' => ['required'],
      'meter_no' => ['nullable', Rule::unique('sqlSrvHousewiring.Service Connect Table', 'MeterNo')->ignore($changeMeterRequest->control_no, 'SCONo')],
      'process_date' => ['required'],
    ]);

    try {
      $this->multiConnectionTransaction->run([null, 'sqlSrvHousewiring'], function () use ($request, $changeMeterRequest) {
        $kwhMeterRequest = KwhMeterRequest::find($request->kwh_meter_request_control_no);

        $changeMeterRequest->update([
          'first_name' => $request->first_name,
          'middle_name' => null,
          'last_name' => $request->last_name,
          'contact_no' => $request->contact_no,
          'area_id' => $request->area_id,
          'municipality_id' => $request->municipality,
          'barangay_id' => $request->barangay,
          'sitio' => $request->sitio,
          'care_of' => $request->care_of,
          'feeder_id' => $request->feeder_id,
          'membership_or' => $request->membership_or,
          'consumer_type' => $request->consumer_type,
          'old_meter_no' => $request->old_meter,
          'meter_or_number' => $request->meter_or_no,
          'meter_or_date' => null,
          'type_of_meter' => $kwhMeterRequest->meter_code_id ?? null,
          'last_reading' => $request->last_reading,
          'initial_reading' => $request->reading_initial,
          'remarks' => $request->remarks,
          'location' => $request->location,
          'kwh_meter_request_id' => $request->kwh_meter_request_control_no,
          'email' => $request->email,
        ]);

        $this->syncFees($changeMeterRequest, $request);
        $this->housewiringRecord->sync($changeMeterRequest->refresh(), $this->housewiringDetails($request));
      });
    } catch (Throwable $exception) {
      Log::error('Updating a change meter request failed', ['change_meter_request_id' => $changeMeterRequest->id, 'error' => $exception->getMessage()]);

      return back()->withInput()->withError('The change meter request could not be updated. Nothing was changed. Please try again.');
    }

    return redirect(route('indexCM'))->withSuccess('Record Successfully Updated! </br> SCO No:' . $changeMeterRequest->control_no);
  }

  /**
   * Remove the specified resource from storage.
   */
  public function destroy(string $id)
  {
    $changeMeterRequest = ChangeMeterRequest::findOrFail($id);

    if (! $changeMeterRequest->canBeArchived()) {
      return redirect(route('indexCM'))->withError('An ACTED - COMPLETED request cannot be archived. Reset its status first.');
    }

    try {
      $this->multiConnectionTransaction->run([null, 'sqlSrvHousewiring'], function () use ($changeMeterRequest) {
        // Liquidation-type request: unlink tracking record
        $changeMeterRequest->kwhMeterRequestSerialNumbers()->update(['change_meter_request_id' => null]);

        // Restore the meter's link back to its original kWh meter request
        $meter = Meter::where('serial_number', $changeMeterRequest->new_meter_no)->first();

        if ($meter) {
          $meter->update([
            'control_type' => 'kWh Meter Request',
            'account_number' => null,
            'control_no' => $meter->currentKwhMeterRequest?->control_no,
          ]);
        } elseif ($changeMeterRequest->new_meter_no) {
          Log::warning('Meter not found while archiving change meter request', [
            'change_meter_request_id' => $changeMeterRequest->id,
            'new_meter_no' => $changeMeterRequest->new_meter_no,
          ]);
        }

        // Put the accepted slip back to pending
        $changeMeterRequest->changeMeterRequestSlips()->update([
          'status' => ChangeMeterRequestSlip::STATUS_PENDING,
          'change_meter_request_id' => null,
        ]);

        ChangeMeterRequestFees::where('cm_control_no', $changeMeterRequest->id)->delete();
        $this->housewiringRecord->archive($changeMeterRequest);

        $changeMeterRequest->delete();
      });
    } catch (Throwable $exception) {
      Log::error('Archiving a change meter request failed', ['change_meter_request_id' => $changeMeterRequest->id, 'error' => $exception->getMessage()]);

      return back()->withError('The record could not be archived. Nothing was changed. Please try again.');
    }

    return redirect(route('indexCM'))->withSuccess('Record Successfully Archived!');
  }

  public function printChangeMeterRequest(Request $request, string $id)
  {
    $change_meter_request = ChangeMeterRequest::find($id);

    $coordinates = DB::connection('sqlSrvBilling')->table('Consumers Table')->where('Accnt No', $change_meter_request->account_number)->select('latitude', 'longitude')->first(); // Fetch the coordinates as an object

    // Add coordinates to the model instance
    $change_meter_request->latitude = $coordinates->latitude ?? null;
    $change_meter_request->longitude = $coordinates->longitude ?? null;

    // Get signature data if it exists
    $signatureResponse = $this->signatureService->getSignatures($id);
    $signatures = $signatureResponse['success'] ? collect($signatureResponse['data']) : collect();
    $change_meter_request->signatures = $signatures;

    // dd($change_meter_request);
    view()->share('data', $change_meter_request);
    $pdf = PDF::loadView('service_connect_order.change_meter.print_cm_request_pdf');
    return $pdf->stream();
  }

  function validateMeterPosting(Request $request)
  {
    if ($request->get('meter_no')) {
      $meter_no = $request->get('meter_no');
      $change_meter = DB::table('change_meter_requests')->where('new_meter_no', $meter_no);

      $posted_history = DB::table('posted_meters_history')->where('new_meter_no', $meter_no);
      if ($change_meter->count() > 0 && $posted_history->count() > 0) {
        $control_no = $change_meter->first()->control_no;
        return ['not_unique', $control_no];
      } else {
        return ['unique', null];
      }
    }

    if ($request->get('seal_no')) {
      $seal_no = $request->get('seal_no');
      $data = DB::table('posted_meters_history')->where('leyeco_seal_no', $seal_no);
      if ($data->count() > 0) {
        $control_no = $data->first()->sco_no;
        return ['not_unique', $control_no];
      } else {
        return ['unique', null];
      }
    }

    if ($request->get('erc_seal')) {
      $erc_seal = $request->get('erc_seal');
      $data = DB::table('posted_meters_history')->where('erc_seal_no', $erc_seal);
      if ($data->count() > 0) {
        $control_no = $data->first()->sco_no;
        return ['not_unique', $control_no];
      } else {
        return ['unique', null];
      }
    }
  }

  public function meterPosting(Request $request)
  {
    $this->validate($request, [
      'cm_id' => ['required', 'integer', 'exists:change_meter_requests,id'],
      'status' => ['required', Rule::in([ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED, ChangeMeterRequest::STATUS_ACTED_COMPLETED])],
      'date_acted' => ['required', 'date_format:Y-m-d'],
      'time' => ['required', 'date_format:H:i'],
      'meter_no' => ['nullable', 'required_if:status,' . ChangeMeterRequest::STATUS_ACTED_COMPLETED, 'string', 'max:255'],
      'seal_no' => ['nullable', 'string', 'max:255'],
      'erc_seal' => ['nullable', 'string', 'max:255'],
      'damage_cause' => ['nullable', 'integer', 'exists:kwh_meter_damage_cause_types,id'],
      'crew' => ['nullable', 'integer', 'exists:change_meter_contractors,id'],
      'area_id' => ['nullable', 'integer', 'exists:areas,id'],
      'feeder_id' => ['nullable', 'integer', 'exists:feeders,id'],
      'care_of' => ['nullable', 'string', 'max:255'],
      'last_reading' => ['nullable', 'numeric'],
      'reading_initial' => ['nullable', 'numeric'],
      'crew_remarks' => ['nullable', 'string'],
    ], [
      'meter_no.required_if' => 'The meter no. is required when the request is ACTED - COMPLETED.',
    ]);

    $changeMeterRequest = ChangeMeterRequest::findOrFail($request->cm_id);

    if (! $changeMeterRequest->canBePosted()) {
      return back()->withError('This request is already ACTED - COMPLETED. Reset its status before posting it again.');
    }

    $dateTimeActed = Carbon::createFromFormat('Y-m-d H:i', $request->date_acted . ' ' . $request->time);

    try {
      $this->multiConnectionTransaction->run([null, 'sqlSrvBilling'], function () use ($request, $changeMeterRequest, $dateTimeActed) {
        $changeMeterRequest->update(array_filter([
          'new_meter_no' => $request->meter_no,
          'date_time_acted' => $dateTimeActed->format('Y-m-d H:i:s'),
          'care_of' => $request->care_of,
          'feeder_id' => $request->feeder_id,
          'area_id' => $request->area_id,
          'last_reading' => $request->last_reading,
          'initial_reading' => $request->reading_initial,
          'crew' => $request->crew,
          'status' => $request->status,
          'damage_cause' => $request->damage_cause,
          'crew_remarks' => $request->crew_remarks,
        ], fn ($value) => ! is_null($value)));

        if ($changeMeterRequest->isCompleted()) {
          $this->recordCompletedPosting($changeMeterRequest, $request);
        }

        // Liquidation: mark the kWh meter request serial of this change meter request as posted
        if ($changeMeterRequest->kwh_meter_request_id) {
          KwhMeterRequestSerialNumber::where('kwh_meter_request_id', $changeMeterRequest->kwh_meter_request_id)
            ->where('change_meter_request_id', $changeMeterRequest->id)
            ->update(['status' => 1]);
        }
      });
    } catch (Throwable $exception) {
      Log::error('Posting a change meter request failed', ['change_meter_request_id' => $changeMeterRequest->id, 'error' => $exception->getMessage()]);

      return back()->withError('Posting failed. Nothing was saved. Please try again.');
    }

    if ($changeMeterRequest->isCompleted()) {
      $this->notifier->completed($changeMeterRequest);
    }

    return back()->withSuccess('Successfully Posted!');
  }

  /**
   * ACTED - COMPLETED: put the new meter on the consumer's Billing record and keep the posting history.
   */
  private function recordCompletedPosting(ChangeMeterRequest $changeMeterRequest, Request $request): void
  {
    $billingConsumers = DB::connection('sqlSrvBilling')->table('Consumers Table');

    $existingRemarks = trim((clone $billingConsumers)->where('Accnt No', $changeMeterRequest->account_number)->value('Remarks') ?? '');
    $postingRemarks = '| OM: ' . $changeMeterRequest->old_meter_no . ' DI: ' . date('m/d/y', strtotime($request->date_acted));

    (clone $billingConsumers)
      ->where('Accnt No', $changeMeterRequest->account_number)
      ->update([
        'Serial No' => $changeMeterRequest->new_meter_no,
        'Remarks' => $existingRemarks . $postingRemarks,
      ]);

    // The old meter, if it is in our inventory, is no longer available
    Meter::where('serial_number', $changeMeterRequest->old_meter_no)->first()?->update(['status' => 2]);

    ChangeMeterRequestPostingHistory::create([
      'sco_no' => $changeMeterRequest->control_no,
      'old_meter_no' => $changeMeterRequest->old_meter_no,
      'new_meter_no' => $changeMeterRequest->new_meter_no,
      'process_date' => date('Y-m-d', strtotime($changeMeterRequest->created_at)),
      'date_installed' => date('Y-m-d H:i:s', strtotime($request->date_acted)),
      'action_status' => $changeMeterRequest->status,
      'area' => $changeMeterRequest->area?->name,
      'feeder' => $changeMeterRequest->feeder?->feeder_name,
      'leyeco_seal_no' => $request->seal_no,
      'serial_no' => null,
      'erc_seal_no' => $request->erc_seal,
      'posted_by' => Auth::id(),
      'created_at' => Carbon::now(),
      'account_no' => $changeMeterRequest->account_number,
    ]);
  }

  public function cmDispatched(Request $request)
  {
    $this->validate($request, [
      'cm_id' => ['required', 'integer', 'exists:change_meter_requests,id'],
      'crew_dispatched' => ['required', 'integer', $this->activeCrewRule()],
    ], [
      'crew_dispatched.exists' => 'The selected crew does not exist or is inactive.',
    ]);

    $changeMeterRequest = ChangeMeterRequest::findOrFail($request->cm_id);

    if (! $changeMeterRequest->isPending()) {
      return back()->withError('Only pending requests can be dispatched.');
    }

    $changeMeterRequest->update([
      'status' => ChangeMeterRequest::STATUS_DISPATCHED,
      'crew' => $request->crew_dispatched,
      'dispatched_date' => Carbon::now(),
    ]);

    $this->notifier->dispatched($changeMeterRequest);

    return back()->withSuccess('Successfully Dispatched!');
  }

  private function activeCrewRule(): \Illuminate\Validation\Rules\Exists
  {
    return Rule::exists('change_meter_contractors', 'id')->where('status', 1)->whereNull('deleted_at');
  }

  public function cmAssignMeter(Request $request)
  {
    $this->validate($request, [
      'cm_id' => ['required', 'integer', 'exists:change_meter_requests,id'],
      'new_meter_serial_no' => ['required', 'integer', 'exists:meters,id'],
    ]);

    $changeMeterRequest = ChangeMeterRequest::findOrFail($request->cm_id);
    $meter = Meter::findOrFail($request->new_meter_serial_no);

    try {
      DB::transaction(function () use ($changeMeterRequest, $meter) {
        $changeMeterRequest->update(['new_meter_no' => $meter->serial_number]);

        $updatedSerialCount = KwhMeterRequestSerialNumber::where('meter_id', $meter->id)
          ->where('kwh_meter_request_id', $changeMeterRequest->kwh_meter_request_id)
          ->update([
            'change_meter_request_id' => $changeMeterRequest->id,
            'status' => 0,
            'action_status' => null,
          ]);

        if ($updatedSerialCount === 0) {
          throw new \RuntimeException('No matching kWh meter serial number record found to update.');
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

  public function cmTransferOfDispatching(Request $request)
  {
    $this->validate($request, [
      'cm_id' => ['required', 'integer', 'exists:change_meter_requests,id'],
      'crew_dispatched_to' => ['required', 'integer', $this->activeCrewRule()],
    ], [
      'crew_dispatched_to.exists' => 'The selected crew does not exist or is inactive.',
    ]);

    $changeMeterRequest = ChangeMeterRequest::findOrFail($request->cm_id);

    if (! $changeMeterRequest->isDispatched()) {
      return back()->withError('Only dispatched requests can be transferred.');
    }

    $result = $this->changeMeterService->transferChangeMeterRequest($changeMeterRequest->id, $request->crew_dispatched_to);

    if (! $result['success']) {
      Log::error('Transferring a change meter request failed', ['change_meter_request_id' => $changeMeterRequest->id, 'error' => $result['message']]);

      return back()->withError('The transfer failed. Please try again.');
    }

    return back()->withSuccess($result['message']);
  }

  public function search(Request $request)
  {
    // $control_no = $request->input('control_no');
    // $f_name = $request->input('first_name');
    // $l_name = $request->input('last_name');
    // $meter_no = $request->input('meter_no');
    // $old_meter_no = $request->input('old_meter_no');
    $status = $request->input('status');
    $cm_request = ChangeMeterRequest::query();
    $meter_damage_causes = KwhMeterDamageCauseType::pluck('name', 'id');

    if ($request->filled('search')) {
      $searchTerm = $request->search;
      $cm_request->where(function ($q) use ($searchTerm) {
        $q->where('control_no', 'LIKE', '%' . $searchTerm . '%')
          ->orWhere('new_meter_no', 'LIKE', '%' . $searchTerm . '%')
          ->orWhere('old_meter_no', 'LIKE', '%' . $searchTerm . '%')
          ->orWhere('first_name', 'LIKE', '%' . $searchTerm . '%')
          ->orWhere('last_name', 'LIKE', '%' . $searchTerm . '%')
          ->orWhere('account_number', 'LIKE', '%' . $searchTerm . '%');
      });
    }

    if ($status !== null && $status !== '') {
      if ($status == 'unacted') {
        // dd($status);
        $cm_request->whereNull('status');
      }
      if ($status == 'dispatched') {
        // dd($status);
        $cm_request->where('status', 3);
      }
      if ($status == 'acted_not_completed') {
        // dd($status);
        $cm_request->where('status', 1);
      }
      if ($status == 'acted_completed') {
        // dd($status);
        $cm_request->where('status', 2);
      }
    }
    $cm_requests = $cm_request->orderBy('control_no', 'DESC')->paginate(9)->withQueryString();

    $ref_employees = ChangeMeterRequestContractor::with('teamLeadContractor')
      ->where('status', 1)
      ->orderBy('last_name', 'ASC')
      ->get()
      ->map(function ($contractor) {
        $fullName = $contractor->last_name . ', ' . $contractor->first_name;
        if ($contractor->teamLeadContractor && $contractor->teamLeadContractor->contractor_team_leader_full_name) {
          $fullName .= ' (' . $contractor->teamLeadContractor->contractor_team_leader_full_name . ')';
        }
        return [
          'id' => $contractor->id,
          'full_name' => $fullName,
        ];
      });

    $change_meter_status_count = $this->getStatusCountsArray();

    // return view('products.index', compact('products'));
    return view('service_connect_order.change_meter.index', compact('cm_requests', 'ref_employees', 'change_meter_status_count', 'meter_damage_causes'));
  }

  public function view(string $id)
  {
    $cm_request = ChangeMeterRequest::find($id);

    // Get signature data if it exists
    $signatureResponse = $this->signatureService->getSignatures($id);
    $signatures = $signatureResponse['success'] ? collect($signatureResponse['data']) : collect();

    // Get audit logs for this change meter request
    $audits = $cm_request->audits()->with('user')->orderBy('created_at', 'desc')->get();

    return view('service_connect_order.change_meter.view_acted_request', compact('cm_request', 'signatures', 'audits'));
  }

  public function viewReport(Request $request)
  {
    $municipalities = DB::table('municipalities')->select('*')->orderBy('municipality_name', 'asc')->get();

    $contractors = ChangeMeterLeadContractor::pluck('contractor_team_leader_full_name', 'id');

    $damage_meter_causes = KwhMeterDamageCauseType::pluck('name', 'id');

    return view('service_connect_order.change_meter.report', compact('municipalities', 'contractors', 'damage_meter_causes') + ['areas' => Area::orderBy('id')->get()]);
  }

  public function generateReport(Request $request)
  {
    // Start building the query
    $query = ChangeMeterRequest::query();

    // Add the app_status condition if it is set to 1
    if ($request->app_status == 1) {
      $query->whereNull('status'); // unacted
      $query->whereBetween('created_at', [$request->date_from, $request->date_to]);
    }

    if ($request->app_status == 2) {
      $query->whereBetween('date_time_acted', [$request->date_from, $request->date_to]);
      $query->where('status', 2); // acted - completed
    }

    if ($request->app_status == 3) {
      $query->where('status', 1); // acted - not completed
      $query->whereBetween('date_time_acted', [$request->date_from, $request->date_to]);
    }

    if ($request->app_status == 4) {
      $query->where('status', 3); // DISPATCHED
      $query->whereBetween('dispatched_date', [$request->date_from, $request->date_to]);
    }

    if ($request->area) {
      $query->where('area_id', $request->area);
    }

    if ($request->municipality) {
      $query->where('municipality_id', $request->municipality);
    }

    if ($request->barangay) {
      $query->where('barangay_id', $request->barangay);
    }

    if ($request->damage_cause) {
      $query->where('damage_cause', $request->damage_cause);
    }

    if ($request->contractor_id) {
      // get all crew of this contractor
      $crews = ChangeMeterRequestContractor::where('team_leader_id', $request->contractor_id)->pluck('id')->toArray();
      $query->whereIn('crew', $crews);
      $contractor = ChangeMeterLeadContractor::where('id', $request->contractor_id)->select('contractor_team_leader_full_name', 'signature_path')->first();
      view()->share('contractor', $contractor);
    }

    // Execute the query and get the results
    $change_meter_requests = $query->get();

    // Get all request IDs
    $requestIds = $change_meter_requests->pluck('id')->toArray();

    // Get all signatures at once (this depends on your SignatureService implementation)
    $allSignatures = [];
    if (!empty($requestIds)) {
      // You might need to modify your SignatureService to support batch retrieval
      foreach ($requestIds as $requestId) {
        $signatureResponse = $this->signatureService->getSignatures($requestId);
        if ($signatureResponse['success']) {
          $allSignatures[$requestId] = collect($signatureResponse['data']);
        }
      }
    }

    $checkedBy = Employee::where('first_name', 'Elma')->first();
    $notedBy = Employee::where('first_name', 'Ghanda')->first();
    $approvedBy = Employee::where('first_name', 'Ana Maria Lourdes')->first();
    // dd($approvedBy);

    // $employee_signatures = Employee::select('first_name')->whereIn('first_name', ['Ghanda','Analou','Elma'])->get();

    view()->share('datas', $change_meter_requests);
    view()->share('signatures', $allSignatures);
    view()->share('checkedBy', $checkedBy);
    view()->share('notedBy', $notedBy);
    view()->share('approvedBy', $approvedBy);
    $pdf = PDF::loadView('service_connect_order.change_meter.pdf_reports')->setPaper('legal', 'landscape');
    return $pdf->stream();
  }

  public function getAccountDetails(Request $request)
  {
    $search = $request->search;

    // Query Consumers Table with subquery to exclude blocked accounts
    $accounts = DB::table('Consumers Table')->whereNotIn('Accnt No', function ($query) {
      $query
        ->select('account_number')
        ->from('change_meter_requests')
        ->where(function ($q) {
          $q->whereNull('status')->orWhere('status', 0)->orWhere('status', 3);
        })
        ->whereNull('deleted_at')
        ->distinct();
    });

    if ($search !== '') {
      $accounts->where('Accnt No', 'like', '%' . $search . '%');
    }

    $accounts->select('Accnt No as id', 'Name', 'Address', 'OR No', 'Date', 'Prev Reading', 'Serial No', 'Cons Type');

    $data = $accounts->paginate(10, ['*'], 'page', $request->page);
    return response()->json($data);
  }

  /**
   * Get audit logs for a specific change meter request
   */
  public function getAuditLogs(string $id)
  {
    try {
      $cm_request = ChangeMeterRequest::findOrFail($id);
      $audits = $cm_request->audits()->with('user')->orderBy('created_at', 'desc')->get();

      $formattedAudits = $audits->map(function ($audit) {
        $changes = [];
        $createdData = [];

        if ($audit->event == 'created' && $audit->new_values) {
          // For created events, show important initial values
          $importantFields = ['control_no', 'first_name', 'last_name', 'account_number', 'area_id', 'municipality_id', 'barangay_id', 'old_meter_no', 'type_of_meter', 'created_by'];

          foreach ($importantFields as $field) {
            if (array_key_exists($field, $audit->new_values)) {
              $createdData[] = [
                'field' => ucwords(str_replace('_', ' ', $field)),
                'value' => is_null($audit->new_values[$field]) ? 'NULL' : $audit->new_values[$field],
              ];
            }
          }

          // If no important fields found, show first 8 fields
          if (empty($createdData)) {
            $count = 0;
            foreach ($audit->new_values as $key => $value) {
              if ($count >= 8) {
                break;
              }
              $createdData[] = [
                'field' => ucwords(str_replace('_', ' ', $key)),
                'value' => is_null($value) ? 'NULL' : $value,
              ];
              $count++;
            }
          }
        }

        if ($audit->event == 'updated' && $audit->old_values && $audit->new_values) {
          foreach ($audit->new_values as $key => $newValue) {
            if (array_key_exists($key, $audit->old_values) && $audit->old_values[$key] != $newValue) {
              $changes[] = [
                'field' => ucwords(str_replace('_', ' ', $key)),
                'old_value' => is_null($audit->old_values[$key]) ? 'NULL' : $audit->old_values[$key],
                'new_value' => is_null($newValue) ? 'NULL' : $newValue,
              ];
            }
          }
        }

        return [
          'id' => $audit->id,
          'event' => $audit->event,
          'user_name' => $audit->user ? $audit->user->name : 'System',
          'created_at' => $audit->created_at->format('M d, Y h:i A'),
          'changes' => $changes,
          'created_data' => $createdData,
          'ip_address' => $audit->ip_address,
          'user_agent' => $audit->user_agent,
        ];
      });

      return response()->json([
        'success' => true,
        'data' => $formattedAudits,
        'total' => $audits->count(),
      ]);
    } catch (\Exception $e) {
      return response()->json(
        [
          'success' => false,
          'message' => 'Failed to fetch audit logs: ' . $e->getMessage(),
        ],
        500,
      );
    }
  }

  /**
   * Export audit logs for a specific change meter request to CSV
   */
  public function exportAuditLogs(string $id)
  {
    try {
      $cm_request = ChangeMeterRequest::findOrFail($id);
      $audits = $cm_request->audits()->with('user')->orderBy('created_at', 'desc')->get();

      $filename = 'change_meter_audit_logs_' . $cm_request->control_no . '_' . date('Y-m-d_H-i-s') . '.csv';

      $headers = [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => 'attachment; filename="' . $filename . '"',
      ];

      $callback = function () use ($audits, $cm_request) {
        $file = fopen('php://output', 'w');

        // Add CSV headers
        fputcsv($file, ['Control No', 'Date & Time', 'User', 'Event', 'Field Changed', 'Old Value', 'New Value', 'IP Address', 'User Agent']);

        foreach ($audits as $audit) {
          if ($audit->event == 'created' && $audit->new_values) {
            // For created events, export important initial values
            $importantFields = ['control_no', 'first_name', 'last_name', 'account_number', 'area_id', 'old_meter_no', 'type_of_meter'];

            foreach ($importantFields as $field) {
              if (array_key_exists($field, $audit->new_values)) {
                fputcsv($file, [$cm_request->control_no, $audit->created_at->format('M d, Y h:i A'), $audit->user ? $audit->user->name : 'System', ucfirst($audit->event), ucwords(str_replace('_', ' ', $field)), '-', is_null($audit->new_values[$field]) ? 'NULL' : $audit->new_values[$field], $audit->ip_address, $audit->user_agent]);
              }
            }
          } elseif ($audit->event == 'updated' && $audit->old_values && $audit->new_values) {
            foreach ($audit->new_values as $key => $newValue) {
              if (array_key_exists($key, $audit->old_values) && $audit->old_values[$key] != $newValue) {
                fputcsv($file, [$cm_request->control_no, $audit->created_at->format('M d, Y h:i A'), $audit->user ? $audit->user->name : 'System', ucfirst($audit->event), ucwords(str_replace('_', ' ', $key)), is_null($audit->old_values[$key]) ? 'NULL' : $audit->old_values[$key], is_null($newValue) ? 'NULL' : $newValue, $audit->ip_address, $audit->user_agent]);
              }
            }
          } elseif ($audit->event == 'deleted' && $audit->old_values) {
            // For deleted events, show key fields that were deleted
            $keyFields = ['control_no', 'first_name', 'last_name', 'account_number', 'status'];
            foreach ($keyFields as $field) {
              if (array_key_exists($field, $audit->old_values)) {
                fputcsv($file, [$cm_request->control_no, $audit->created_at->format('M d, Y h:i A'), $audit->user ? $audit->user->name : 'System', ucfirst($audit->event), ucwords(str_replace('_', ' ', $field)), is_null($audit->old_values[$field]) ? 'NULL' : $audit->old_values[$field], '-', $audit->ip_address, $audit->user_agent]);
              }
            }
          } else {
            // For other events or events without detailed data
            fputcsv($file, [$cm_request->control_no, $audit->created_at->format('M d, Y h:i A'), $audit->user ? $audit->user->name : 'System', ucfirst($audit->event), $audit->event == 'created' ? 'Record Created' : 'Record ' . ucfirst($audit->event), '-', '-', $audit->ip_address, $audit->user_agent]);
          }
        }

        fclose($file);
      };

      return response()->stream($callback, 200, $headers);
    } catch (\Exception $e) {
      return redirect()
        ->back()
        ->with('error', 'Failed to export audit logs: ' . $e->getMessage());
    }
  }

  /**
   * Get KWH meter request details for auto-fill
   */
  public function getKwhMeterRequestDetails(Request $request)
  {
    try {
      $controlNo = $request->get('control_no');

      $kwhMeterRequest = KwhMeterRequest::with(['user', 'meterType'])
        ->where('id', $controlNo)
        ->first();

      if (!$kwhMeterRequest) {
        return response()->json([
          'success' => false,
          'message' => 'KWH meter request not found',
        ]);
      }

      return response()->json([
        'success' => true,
        'data' => [
          'requested_by' => $kwhMeterRequest->user->name,
          'meter_type' => $kwhMeterRequest->meterType ? $kwhMeterRequest->meterType->meter_brand . ' - ' . $kwhMeterRequest->meterType->meter_code : 'N/A',
          'quantity' => $kwhMeterRequest->quantity,
          'remaining' => $kwhMeterRequest->remaining_quantity,
        ],
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Error fetching KWH meter request details: ' . $e->getMessage(),
      ]);
    }
  }

  /**
   * Get available meter serial numbers for a KWH meter request
   */
  public function getKwhMeterSerialNumbers(Request $request)
  {
    try {
      $controlNo = $request->get('control_no');
      $changeMeterRequestId = $request->get('change_meter_request_id'); // Get the change meter request ID if editing

      $kwhMeterRequest = KwhMeterRequest::where('id', $controlNo)->first();

      if (!$kwhMeterRequest) {
        return response()->json([
          'success' => false,
          'message' => 'KWH meter request not found',
        ]);
      }

      // Get meters assigned to this KWH meter request (only those that are not linked to a change meter request or are linked but not yet acted upon or acted but not completed)
      $vailableMeters = Meter::join('kwh_meter_request_serial_numbers', 'meters.id', '=', 'kwh_meter_request_serial_numbers.meter_id')
        ->leftjoin('change_meter_requests', 'kwh_meter_request_serial_numbers.change_meter_request_id', '=', 'change_meter_requests.id')
        ->where('kwh_meter_request_serial_numbers.kwh_meter_request_id', $kwhMeterRequest->id)
        ->whereNull('kwh_meter_request_serial_numbers.deleted_at')
        ->where(function ($query) {
          $query
            ->where(function ($query) {
              $query
                ->whereNotNull('kwh_meter_request_serial_numbers.change_meter_request_id')
                ->where(function ($q) {
                  $q->where('change_meter_requests.status', 1)->orWhereNull('change_meter_requests.status'); // qualified
                })
                ->where('kwh_meter_request_serial_numbers.action_status', false);
            })
            ->orWhere(function ($query) {
              $query->whereNull('kwh_meter_request_serial_numbers.change_meter_request_id')->where('kwh_meter_request_serial_numbers.status', 0);
            });
        })
        ->select('meters.id', 'meters.serial_number', 'meters.erc_seal_number', 'meters.leyeco_seal_number')
        ->get();
      return response()->json([
        'success' => true,
        'data' => $vailableMeters,
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Error fetching meter serial numbers: ' . $e->getMessage(),
      ]);
    }
  }

  /**
   * Get meter seal details by meter ID
   */
  public function getMeterSealDetails(Request $request)
  {
    try {
      $meterId = $request->get('meter_id');

      $meter = Meter::find($meterId);

      if (!$meter) {
        return response()->json([
          'success' => false,
          'message' => 'Meter not found',
        ]);
      }

      return response()->json([
        'success' => true,
        'data' => [
          'serial_number' => $meter->serial_number,
          'erc_seal' => $meter->erc_seal_number,
          'leyeco_seal' => $meter->leyeco_seal_number,
        ],
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Error fetching meter seal details: ' . $e->getMessage(),
      ]);
    }
  }

  /**
   * Private helper method to get status counts as array (for internal use)
   */
  private function getStatusCountsArray()
  {
    $today_count = [
      'unacted' =>
        ChangeMeterRequest::whereNull('status')
          ->whereDate('created_at', '=', Carbon::today()->toDateString())
          ->count() ?? 0,
      'acted_completed' =>
        ChangeMeterRequest::where('status', 2)
          ->whereDate('created_at', '=', Carbon::today()->toDateString())
          ->count() ?? 0,
      'acted_not_completed' =>
        ChangeMeterRequest::where('status', 1)
          ->whereDate('created_at', '=', Carbon::today()->toDateString())
          ->count() ?? 0,
      'dispatched' =>
        ChangeMeterRequest::where('status', 3)
          ->whereDate('created_at', '=', Carbon::today()->toDateString())
          ->count() ?? 0,
    ];

    $yesterday_count = [
      'unacted' =>
        ChangeMeterRequest::whereNull('status')
          ->whereDate('created_at', '=', Carbon::yesterday()->toDateString())
          ->count() ?? 0,
      'acted_completed' =>
        ChangeMeterRequest::where('status', 2)
          ->whereDate('created_at', '=', Carbon::yesterday()->toDateString())
          ->count() ?? 0,
      'acted_not_completed' =>
        ChangeMeterRequest::where('status', 1)
          ->whereDate('created_at', '=', Carbon::yesterday()->toDateString())
          ->count() ?? 0,
      'dispatched' =>
        ChangeMeterRequest::where('status', 3)
          ->whereDate('created_at', '=', Carbon::yesterday()->toDateString())
          ->count() ?? 0,
    ];

    $old_transaction_count = [
      'unacted' =>
        ChangeMeterRequest::whereNull('status')
          ->whereDate('created_at', '<', Carbon::yesterday()->toDateString())
          ->count() ?? 0,
      'acted_completed' =>
        ChangeMeterRequest::where('status', 2)
          ->whereDate('created_at', '<', Carbon::yesterday()->toDateString())
          ->count() ?? 0,
      'acted_not_completed' =>
        ChangeMeterRequest::where('status', 1)
          ->whereDate('created_at', '<', Carbon::yesterday()->toDateString())
          ->count() ?? 0,
      'dispatched' =>
        ChangeMeterRequest::where('status', 3)
          ->whereDate('created_at', '<', Carbon::yesterday()->toDateString())
          ->count() ?? 0,
    ];

    $total_count = [
      'unacted' => ChangeMeterRequest::whereNull('status')->count() ?? 0,
      'acted_completed' => ChangeMeterRequest::where('status', 2)->count() ?? 0,
      'acted_not_completed' => ChangeMeterRequest::where('status', 1)->count() ?? 0,
      'dispatched' => ChangeMeterRequest::where('status', 3)->count() ?? 0,
    ];

    return [
      'today' => $today_count,
      'yesterday' => $yesterday_count,
      'old_transactions' => $old_transaction_count,
      'total' => $total_count,
    ];
  }

  /**
   * API endpoint to get status counts (returns JSON response)
   */
  public function getChangeMeterRequestStatusCounts()
  {
    try {
      $data = $this->getStatusCountsArray();

      return response()->json([
        'success' => true,
        'data' => $data,
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Error fetching status counts: ' . $e->getMessage(),
      ]);
    }
  }
  /**
   * Fetch approved KWH meter requests with their available quantity,
   * computed based on how many ChangeMeterRequests have already used them.
   *
   * @param int|null $excludeChangeMeterRequestId The current change meter request id to exclude when editing
   * @return \Illuminate\Support\Collection
   */
  private function getAvailableKwhMeterRequests($excludeChangeMeterRequestId = null)
  {
    return KwhMeterRequest::select('id', 'control_no', 'quantity', 'user_id')
      ->orderBy('id', 'DESC')
      ->where('approved_at', '!=', null)
      ->with('user')
      ->withCount([
        'changeMeterRequests as used_quantity' => function ($query) use ($excludeChangeMeterRequestId) {
          $query->whereNull('deleted_at');
          $query->where(function ($q) {
            $q->where('status', '<>', 1)->orWhereNull('status');
          }); // exclude acted not completed requests

          if ($excludeChangeMeterRequestId) {
            $query->where('id', '!=', $excludeChangeMeterRequestId);
          }
        },
      ])
      ->get()
      ->map(function ($request) {
        $request->available_quantity = $request->quantity - $request->used_quantity;
        return $request;
      })
      ->filter(function ($request) {
        // Only include requests that have available quantity
        return $request->available_quantity > 0;
      })
      ->mapWithKeys(function ($request) {
        // Format: "Control No - (Available: X/Total: Y)"
        $displayText = $request->control_no . ' (' . $request->user->name . ') - (Available: ' . $request->available_quantity . '/' . $request->quantity . ')';

        return [$request->id => $displayText];
      });
  }

  public function resetStatus(Request $request, string $id)
  {
    $this->validate($request, [
      'reason' => [
        'required',
        'string',
        function ($attribute, $value, $fail) {
          if (str_word_count($value) < 10) {
            $fail('The reason must contain at least 10 words.');
          }
        },
      ],
    ]);

    $changeMeterRequest = ChangeMeterRequest::findOrFail($id);

    if (! $changeMeterRequest->canResetStatus()) {
      return back()->withError('Only ACTED - COMPLETED requests can be reset.');
    }

    try {
      $this->multiConnectionTransaction->run([null, 'sqlSrvBilling'], function () use ($request, $changeMeterRequest) {
        $changeMeterRequest->update([
          'status' => ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED,
          'reset_status_reason' => $request->reason,
        ]);

        $meter = Meter::where('serial_number', $changeMeterRequest->new_meter_no)->first();

        if ($meter) {
          // Free the kWh meter request serial so the meter can go to another change meter request
          KwhMeterRequestSerialNumber::where('kwh_meter_request_id', $changeMeterRequest->kwh_meter_request_id)
            ->where('meter_id', $meter->id)
            ->where('change_meter_request_id', $changeMeterRequest->id)
            ->update(['status' => 0, 'action_status' => false]);

          // Give the meter back to its kWh meter request
          $meter->update([
            'control_type' => 'kWh Meter Request',
            'account_number' => null,
            'control_no' => $meter->currentKwhMeterRequest?->control_no,
          ]);
        }

        // Put the old meter back on the consumer's Billing record
        $billingConsumers = DB::connection('sqlSrvBilling')->table('Consumers Table')->where('Accnt No', $changeMeterRequest->account_number);
        $billingConsumer = (clone $billingConsumers)->first(['Serial No', 'Remarks']);

        if ($billingConsumer) {
          $resetRemarks = '| OM: ' . $billingConsumer->{'Serial No'} . ' DI: ' . now()->format('m/d/y');

          (clone $billingConsumers)->update([
            'Serial No' => $changeMeterRequest->old_meter_no,
            'Remarks' => trim($billingConsumer->Remarks ?? '') . $resetRemarks,
          ]);
        }

        DB::table('posted_meters_history')
          ->where('new_meter_no', $changeMeterRequest->new_meter_no)
          ->where('account_no', $changeMeterRequest->account_number)
          ->delete();
      });
    } catch (Throwable $exception) {
      Log::error('Resetting a change meter request status failed', ['change_meter_request_id' => $changeMeterRequest->id, 'error' => $exception->getMessage()]);

      return back()->withError('The status could not be reset. Nothing was changed. Please try again.');
    }

    return back()->withSuccess('Change meter request status has been reset.');
  }
}
