<?php

namespace App\Services\ChangeMeter;

use App\Models\ChangeMeterRequest;
use App\Models\KwhMeterRequestSerialNumber;
use App\Models\Meter;
use App\Support\MultiConnectionTransaction;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Turns an ACTED - COMPLETED change meter request back into ACTED - NOT COMPLETED
 * and undoes what its posting changed in the inventory and in Billing.
 */
class ChangeMeterStatusResetService
{
    public function __construct(private MultiConnectionTransaction $multiConnectionTransaction)
    {
    }

    public function reset(ChangeMeterRequest $changeMeterRequest, string $reason): void
    {
        if (! $changeMeterRequest->canResetStatus()) {
            throw new LogicException('Only ACTED - COMPLETED change meter requests can be reset.');
        }

        $this->multiConnectionTransaction->run([null, 'sqlSrvBilling'], function () use ($changeMeterRequest, $reason) {
            $changeMeterRequest->update([
                'status' => ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED,
                'reset_status_reason' => $reason,
            ]);

            $installedMeter = Meter::where('serial_number', $changeMeterRequest->new_meter_no)->first();

            if ($installedMeter) {
                // Free the kWh meter request serial so the meter can go to another change meter request
                KwhMeterRequestSerialNumber::active()->where('kwh_meter_request_id', $changeMeterRequest->kwh_meter_request_id)
                    ->where('meter_id', $installedMeter->id)
                    ->where('change_meter_request_id', $changeMeterRequest->id)
                    ->update(['status' => 0, 'action_status' => false]);

                $installedMeter->update([
                    'control_type' => 'kWh Meter Request',
                    'account_number' => null,
                    'control_no' => $installedMeter->currentKwhMeterRequest?->control_no,
                ]);
            }

            $this->restoreBillingConsumer($changeMeterRequest);

            DB::table('posted_meters_history')
                ->where('new_meter_no', $changeMeterRequest->new_meter_no)
                ->where('account_no', $changeMeterRequest->account_number)
                ->delete();
        });
    }

    /**
     * Put the old meter back on the consumer's Billing record, noting the reset date.
     */
    private function restoreBillingConsumer(ChangeMeterRequest $changeMeterRequest): void
    {
        $billingConsumers = DB::connection('sqlSrvBilling')
            ->table('Consumers Table')
            ->where('Accnt No', $changeMeterRequest->account_number);

        $billingConsumer = (clone $billingConsumers)->first(['Serial No', 'Remarks']);

        if (! $billingConsumer) {
            return;
        }

        (clone $billingConsumers)->update([
            'Serial No' => $changeMeterRequest->old_meter_no,
            'Remarks' => trim($billingConsumer->Remarks ?? '').'| OM: '.$billingConsumer->{'Serial No'}.' DI: '.now()->format('m/d/y'),
        ]);
    }
}
