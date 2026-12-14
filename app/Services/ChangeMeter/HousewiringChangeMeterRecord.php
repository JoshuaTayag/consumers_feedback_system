<?php

namespace App\Services\ChangeMeter;

use App\Models\ChangeMeterRequest;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the legacy Housewiring "Transaction Table" / "Service Connect Table" rows
 * of a change meter request in step with its meter accessories and calibration fees.
 *
 * The rows exist only while at least one of those two fees is above zero.
 * Run it inside a transaction that includes the sqlSrvHousewiring connection.
 */
class HousewiringChangeMeterRecord
{
    private const CONNECTION = 'sqlSrvHousewiring';

    private const BILLED_FEES = ['meter_accessories', 'calibration_fee'];

    /**
     * @param  array{consumer_type?: ?string, meter_no?: ?string, process_date?: mixed, log_name?: ?string}  $legacyDetails
     */
    public function sync(ChangeMeterRequest $changeMeterRequest, array $legacyDetails): void
    {
        $feeAmounts = $changeMeterRequest->cmr_fees()
            ->whereIn('fees', self::BILLED_FEES)
            ->pluck('amount', 'fees');

        $meterAccessoriesFee = (float) ($feeAmounts['meter_accessories'] ?? 0);
        $calibrationFee = (float) ($feeAmounts['calibration_fee'] ?? 0);

        if ($meterAccessoriesFee <= 0 && $calibrationFee <= 0) {
            $this->delete($changeMeterRequest);

            return;
        }

        $housewiring = DB::connection(self::CONNECTION);
        $legacyKey = ['SCONo' => $changeMeterRequest->control_no];

        $housewiring->table('Transaction Table')->updateOrInsert($legacyKey, [
            'Kwhm Deposit' => $meterAccessoriesFee,
            'Calibration' => $calibrationFee,
            'VATPercentage' => 0.12,
            'WireUnitCost' => 35.0,
            'MeterSeal' => 0.0,
        ]);

        $housewiring->table('Service Connect Table')->updateOrInsert($legacyKey, [
            'Lastname' => $changeMeterRequest->last_name,
            'Firstname' => $changeMeterRequest->first_name,
            'ProcessDate' => $legacyDetails['process_date'] ?? null,
            'ConsumerType' => ($legacyDetails['consumer_type'] ?? '').'/ChangeMeter',
            'MeterNo' => $legacyDetails['meter_no'] ?? null,
            'Remarks' => $changeMeterRequest->remarks,
            'Qty' => 1,
            'LogName' => $legacyDetails['log_name'] ?? null,
            'ContactNo' => $changeMeterRequest->contact_no,
            'Location' => $changeMeterRequest->location,
            'Address' => $changeMeterRequest->address,
            'OwnerCP' => $changeMeterRequest->contact_no,
            'Municipality' => $changeMeterRequest->municipality?->municipality_name,
            'Brgy' => $changeMeterRequest->barangay?->barangay_name,
            'Sitio' => $changeMeterRequest->sitio,
        ]);
    }

    /**
     * Soft-delete the legacy rows (used when the change meter request is archived).
     */
    public function archive(ChangeMeterRequest $changeMeterRequest): void
    {
        foreach (['Transaction Table', 'Service Connect Table'] as $legacyTable) {
            DB::connection(self::CONNECTION)
                ->table($legacyTable)
                ->where('SCONo', $changeMeterRequest->control_no)
                ->update(['deleted_at' => now()]);
        }
    }

    private function delete(ChangeMeterRequest $changeMeterRequest): void
    {
        foreach (['Transaction Table', 'Service Connect Table'] as $legacyTable) {
            DB::connection(self::CONNECTION)
                ->table($legacyTable)
                ->where('SCONo', $changeMeterRequest->control_no)
                ->delete();
        }
    }
}
