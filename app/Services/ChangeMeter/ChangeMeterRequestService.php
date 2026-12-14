<?php

namespace App\Services\ChangeMeter;

use App\Helpers\Helper;
use App\Models\ChangeMeterRequest;
use App\Models\ChangeMeterRequestFees;
use App\Models\ChangeMeterRequestSlip;
use App\Models\Meter;
use App\Support\MultiConnectionTransaction;
use Illuminate\Support\Facades\Log;

/**
 * Creates, updates and archives change meter requests together with their fees,
 * the accepted slip and the legacy Housewiring record, all in one transaction.
 */
class ChangeMeterRequestService
{
    public function __construct(
        private MultiConnectionTransaction $multiConnectionTransaction,
        private HousewiringChangeMeterRecord $housewiringRecord,
    ) {
    }

    /**
     * @param  array<string, mixed>  $attributes  change_meter_requests columns
     * @param  array<string, mixed>  $feeAmounts  fee name => amount, only for the fee inputs that were sent
     * @param  array<string, mixed>  $housewiringDetails  see HousewiringChangeMeterRecord::sync()
     */
    public function create(array $attributes, array $feeAmounts, array $housewiringDetails, ?ChangeMeterRequestSlip $acceptedSlip = null): ChangeMeterRequest
    {
        return $this->multiConnectionTransaction->run([null, 'sqlSrvHousewiring'], function () use ($attributes, $feeAmounts, $housewiringDetails, $acceptedSlip) {
            $changeMeterRequest = ChangeMeterRequest::create($attributes + [
                'control_no' => Helper::IDGeneratorChangeMeter(new ChangeMeterRequest, 'control_no', 5, date('y'), 'CM'),
                'created_at' => today(),
            ]);

            $acceptedSlip?->forceFill([
                'status' => ChangeMeterRequestSlip::STATUS_ACCEPTED,
                'change_meter_request_id' => $changeMeterRequest->id,
            ])->save();

            $this->syncFees($changeMeterRequest, $feeAmounts);
            $this->housewiringRecord->sync($changeMeterRequest, $housewiringDetails);

            return $changeMeterRequest;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $feeAmounts
     * @param  array<string, mixed>  $housewiringDetails
     */
    public function update(ChangeMeterRequest $changeMeterRequest, array $attributes, array $feeAmounts, array $housewiringDetails): void
    {
        $this->multiConnectionTransaction->run([null, 'sqlSrvHousewiring'], function () use ($changeMeterRequest, $attributes, $feeAmounts, $housewiringDetails) {
            $changeMeterRequest->update($attributes);

            $this->syncFees($changeMeterRequest, $feeAmounts);
            $this->housewiringRecord->sync($changeMeterRequest->refresh(), $housewiringDetails);
        });
    }

    public function archive(ChangeMeterRequest $changeMeterRequest): void
    {
        $this->multiConnectionTransaction->run([null, 'sqlSrvHousewiring'], function () use ($changeMeterRequest) {
            // Liquidation-type request: unlink its kWh meter request serial
            $changeMeterRequest->kwhMeterRequestSerialNumbers()->update(['change_meter_request_id' => null]);

            // Give the assigned meter back to its kWh meter request
            $assignedMeter = Meter::where('serial_number', $changeMeterRequest->new_meter_no)->first();

            if ($assignedMeter) {
                $assignedMeter->update([
                    'control_type' => 'kWh Meter Request',
                    'account_number' => null,
                    'control_no' => $assignedMeter->currentKwhMeterRequest?->control_no,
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
    }

    /**
     * A fee above zero is created or updated; a fee sent as zero is removed;
     * a fee that was not sent (or sent empty) is kept as it is.
     *
     * @param  array<string, mixed>  $feeAmounts
     */
    private function syncFees(ChangeMeterRequest $changeMeterRequest, array $feeAmounts): void
    {
        $existingFees = $changeMeterRequest->cmr_fees()->get()->keyBy('fees');

        foreach (ChangeMeterRequestFees::FEE_TYPES as $feeType) {
            $newAmount = $feeAmounts[$feeType] ?? null;
            $existingFee = $existingFees->get($feeType);

            if ($newAmount > 0) {
                if (! $existingFee) {
                    ChangeMeterRequestFees::create([
                        'cm_control_no' => $changeMeterRequest->id,
                        'fees' => $feeType,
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
}
