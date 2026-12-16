<?php

namespace App\Services\ChangeMeter;

use App\Models\ChangeMeterRequest;
use App\Models\ChangeMeterRequestPostingHistory;
use App\Models\KwhMeterRequestSerialNumber;
use App\Models\Meter;
use App\Support\MultiConnectionTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Posts the crew's action on a change meter request. Used by the web "Meter Posting"
 * form and by the mobile app, so both update the same records in the same way.
 */
class ChangeMeterPostingService
{
    public function __construct(
        private MultiConnectionTransaction $multiConnectionTransaction,
        private ChangeMeterRequestNotifier $notifier,
    ) {
    }

    /**
     * @param  array{status: int|string, date_acted: string, time: string, meter_no?: ?string, seal_no?: ?string, erc_seal?: ?string, care_of?: ?string, last_reading?: mixed, reading_initial?: mixed, crew?: ?int, damage_cause?: ?int, crew_remarks?: ?string, area_id?: ?int, feeder_id?: ?int, email?: ?string, consumer_position?: ?string}  $posting
     * @param  callable|null  $alsoInsideTransaction  extra work that must succeed with the posting (the mobile app saves the consumer signature here)
     */
    public function post(ChangeMeterRequest $changeMeterRequest, array $posting, ?callable $alsoInsideTransaction = null): void
    {
        if (! $changeMeterRequest->canBePosted()) {
            throw new LogicException('An ACTED - COMPLETED change meter request cannot be posted again.');
        }

        $dateTimeActed = Carbon::createFromFormat('Y-m-d H:i', $posting['date_acted'].' '.$posting['time']);

        $this->multiConnectionTransaction->run([null, 'sqlSrvBilling'], function () use ($changeMeterRequest, $posting, $dateTimeActed, $alsoInsideTransaction) {
            if ($alsoInsideTransaction) {
                $alsoInsideTransaction();
            }

            $changeMeterRequest->update(array_filter([
                'new_meter_no' => $posting['meter_no'] ?? null,
                'date_time_acted' => $dateTimeActed->format('Y-m-d H:i:s'),
                'care_of' => $posting['care_of'] ?? null,
                'feeder_id' => $posting['feeder_id'] ?? null,
                'area_id' => $posting['area_id'] ?? null,
                'last_reading' => $posting['last_reading'] ?? null,
                'initial_reading' => $posting['reading_initial'] ?? null,
                'crew' => $posting['crew'] ?? null,
                'status' => $posting['status'],
                'damage_cause' => $posting['damage_cause'] ?? null,
                'crew_remarks' => $posting['crew_remarks'] ?? null,
                'email' => $posting['email'] ?? null,
            ], fn ($value) => ! is_null($value)));

            $this->syncMeterInventory($changeMeterRequest);

            if ($changeMeterRequest->isCompleted()) {
                $this->recordPostingHistory($changeMeterRequest, $posting);
                $this->updateBillingConsumer($changeMeterRequest, $posting);

                // The old meter, if it is in our inventory, is no longer available
                Meter::where('serial_number', $changeMeterRequest->old_meter_no)->first()?->update(['status' => 2]);
            }
        });

        if ($changeMeterRequest->isCompleted()) {
            $this->notifier->completed($changeMeterRequest);
        } else {
            $this->notifier->notCompleted($changeMeterRequest);
        }
    }

    /**
     * Liquidation-type request: mark its kWh meter request serial as posted. A completed
     * posting gives the meter to this change meter request; a not-completed one gives it
     * back to the kWh meter request so it can be used again.
     */
    private function syncMeterInventory(ChangeMeterRequest $changeMeterRequest): void
    {
        if (! $changeMeterRequest->kwh_meter_request_id) {
            return;
        }

        $serialNumbers = KwhMeterRequestSerialNumber::active()->where('kwh_meter_request_id', $changeMeterRequest->kwh_meter_request_id)
            ->where('change_meter_request_id', $changeMeterRequest->id);

        $meterIds = (clone $serialNumbers)->pluck('meter_id');

        (clone $serialNumbers)->update([
            'status' => 1,
            'action_status' => $changeMeterRequest->isCompleted(),
        ]);

        $meterControl = $changeMeterRequest->isCompleted()
            ? ['control_type' => 'Change Meter', 'control_no' => $changeMeterRequest->control_no, 'account_number' => $changeMeterRequest->account_number]
            : ['control_type' => 'kWh Meter Request', 'control_no' => $changeMeterRequest->kwhMeterRequest?->control_no, 'account_number' => null];

        Meter::whereIn('id', $meterIds)->update($meterControl);
    }

    private function recordPostingHistory(ChangeMeterRequest $changeMeterRequest, array $posting): void
    {
        ChangeMeterRequestPostingHistory::create([
            'sco_no' => $changeMeterRequest->control_no,
            'old_meter_no' => $changeMeterRequest->old_meter_no,
            'new_meter_no' => $changeMeterRequest->new_meter_no,
            'process_date' => date('Y-m-d', strtotime($changeMeterRequest->created_at)),
            'date_installed' => date('Y-m-d H:i:s', strtotime($posting['date_acted'])),
            'action_status' => $changeMeterRequest->status,
            'area' => $changeMeterRequest->area?->name,
            'feeder' => $changeMeterRequest->feeder?->feeder_name,
            'leyeco_seal_no' => $posting['seal_no'] ?? null,
            'serial_no' => null,
            'erc_seal_no' => $posting['erc_seal'] ?? null,
            'posted_by' => Auth::id(),
            'created_at' => now(),
            'account_no' => $changeMeterRequest->account_number,
        ]);
    }

    /**
     * Put the new meter on the consumer's Billing record.
     */
    private function updateBillingConsumer(ChangeMeterRequest $changeMeterRequest, array $posting): void
    {
        $billingConsumers = DB::connection('sqlSrvBilling')
            ->table('Consumers Table')
            ->where('Accnt No', $changeMeterRequest->account_number);

        $billingConsumer = (clone $billingConsumers)->first(['Remarks', 'emailadd']);

        if (! $billingConsumer) {
            return;
        }

        $billingChanges = [
            'Serial No' => $changeMeterRequest->new_meter_no,
            'Remarks' => trim($billingConsumer->Remarks ?? '').'| OM: '.$changeMeterRequest->old_meter_no.' DI: '.date('m/d/y', strtotime($posting['date_acted'])),
        ];

        $newMeterType = $changeMeterRequest->load('assignedMeter.meterType')->assignedMeter?->meterType;

        if ($newMeterType) {
            $billingChanges['Brand'] = $newMeterType->meter_brand;
            $billingChanges['TypeMtr'] = $newMeterType->meter_code;
        }

        // Billing gets the consumer's email only when it has none and the owner signed for it
        if (empty($billingConsumer->emailadd) && ($posting['consumer_position'] ?? null) === 'Owner' && ! empty($posting['email'])) {
            $billingChanges['emailadd'] = $posting['email'];
        }

        (clone $billingConsumers)->update($billingChanges);
    }
}
