<?php

namespace App\Services\Meter;

use App\Models\ChangeMeterRequest;
use App\Models\KwhMeterRequest;
use App\Models\KwhMeterRequestSerialNumber;
use App\Models\Meter;
use Illuminate\Support\Facades\DB;

/**
 * Assigning meters to transactions and returning them to stock.
 * Used by the Meters page and the Mass Assignment page, so both follow the same rules.
 * Every method runs in one transaction and locks the meter (and kWh meter request) it changes,
 * so two people cannot assign the same meter, or over-fill a request, at the same moment.
 * Rules that refuse throw MeterAssignmentException with a message for the user.
 */
class MeterAssignmentService
{
    /**
     * @param  array{control_type: string, control_no: string|int, account_number?: ?string, withdrawn_by: int, seriv_number: string}  $assignment
     */
    public function assign(Meter $meter, array $assignment): Meter
    {
        return DB::transaction(function () use ($meter, $assignment) {
            $lockedMeter = $this->lockAvailableMeter($meter->id);

            return match ($assignment['control_type']) {
                Meter::CONTROL_TYPE_CHANGE_METER => $this->assignToChangeMeterRequest($lockedMeter, $assignment),
                Meter::CONTROL_TYPE_KWH_METER_REQUEST => $this->assignToKwhMeterRequest(
                    $lockedMeter,
                    $this->lockKwhMeterRequest((int) $assignment['control_no']),
                    (int) $assignment['withdrawn_by'],
                    $assignment['seriv_number'],
                ),
                Meter::CONTROL_TYPE_NEW_CONNECTION => $this->assignToNewConnection($lockedMeter, $assignment),
                default => throw new MeterAssignmentException('Unknown transaction type.'),
            };
        });
    }

    /** Mass Assignment: scan a serial number onto a kWh meter request. Returns the assigned meter. */
    public function assignBySerialNumber(KwhMeterRequest $kwhMeterRequest, string $serialNumber, int $withdrawnBy): Meter
    {
        return DB::transaction(function () use ($kwhMeterRequest, $serialNumber, $withdrawnBy) {
            $meterId = Meter::where('serial_number', $serialNumber)->value('id');

            if ($meterId === null) {
                throw new MeterAssignmentException("No meter with serial number \"{$serialNumber}\" was found.");
            }

            return $this->assignToKwhMeterRequest(
                $this->lockAvailableMeter($meterId),
                $this->lockKwhMeterRequest($kwhMeterRequest->id),
                $withdrawnBy,
                null,
            );
        });
    }

    /** Meters page "Return": takes the meter off its transaction and puts it back in stock. */
    public function returnMeter(Meter $meter): Meter
    {
        return DB::transaction(function () use ($meter) {
            $lockedMeter = Meter::whereKey($meter->id)->lockForUpdate()->firstOrFail();

            if (! $lockedMeter->isAssigned()) {
                throw new MeterAssignmentException('This meter is not assigned to any transaction.');
            }

            if ($lockedMeter->kwh_meter_request_id !== null) {
                if ($lockedMeter->control_type === Meter::CONTROL_TYPE_CHANGE_METER) {
                    throw new MeterAssignmentException("This meter is on change meter request {$lockedMeter->control_no} through a kWh meter request. Change it from that change meter request instead.");
                }

                $assignment = KwhMeterRequestSerialNumber::active()
                    ->where('meter_id', $lockedMeter->id)
                    ->where('kwh_meter_request_id', $lockedMeter->kwh_meter_request_id)
                    ->first();

                if ($assignment !== null) {
                    $this->removeKwhAssignment($assignment);

                    return $lockedMeter->refresh();
                }
            } elseif ($lockedMeter->control_type === Meter::CONTROL_TYPE_CHANGE_METER) {
                $this->releaseFromChangeMeterRequest($lockedMeter);
            }

            $this->putBackInStock($lockedMeter);

            return $lockedMeter;
        });
    }

    /**
     * Mass Assignment "remove", and the kWh part of "Return": the meter goes back to stock.
     * A meter that was used on a change meter request (posted "acted - not completed"), or that belongs
     * to a liquidated kWh meter request, stays listed on the request as "Returned to Stock" for the audit trail.
     * A meter that was never used on an open request is simply taken off (a wrong scan, for example).
     */
    public function removeKwhAssignment(KwhMeterRequestSerialNumber $assignment): void
    {
        DB::transaction(function () use ($assignment) {
            $kwhMeterRequest = KwhMeterRequest::whereKey($assignment->kwh_meter_request_id)->lockForUpdate()->first();
            $assignment = KwhMeterRequestSerialNumber::whereKey($assignment->id)->lockForUpdate()->firstOrFail();

            if ($assignment->isReturned()) {
                throw new MeterAssignmentException('This meter was already returned to stock.');
            }

            $changeMeterRequest = $assignment->change_meter_request_id
                ? ChangeMeterRequest::find($assignment->change_meter_request_id)
                : null;
            $meter = Meter::whereKey($assignment->meter_id)->lockForUpdate()->first();

            if ($changeMeterRequest !== null) {
                // Only a request posted as "acted - not completed" has handed the meter back to the kWh request.
                if ($changeMeterRequest->status === null || (int) $changeMeterRequest->status !== ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED) {
                    throw new MeterAssignmentException("This meter is on change meter request {$changeMeterRequest->control_no}. Change it from that change meter request instead.");
                }

                if ($meter !== null && $changeMeterRequest->new_meter_no === $meter->serial_number) {
                    $changeMeterRequest->update(['new_meter_no' => null]);
                }
            }

            $keepForAuditTrail = $assignment->change_meter_request_id !== null || (bool) $kwhMeterRequest?->is_liquidated;

            if ($keepForAuditTrail) {
                $assignment->update(['returned_at' => now(), 'returned_by' => auth()->id()]);
            } else {
                $assignment->delete();
            }

            if ($meter !== null) {
                $this->putBackInStock($meter);
            }
        });
    }

    /** Meters marked Unavailable (old meters taken from consumers) can be put back in stock. */
    public function makeAvailable(Meter $meter): Meter
    {
        return DB::transaction(function () use ($meter) {
            $lockedMeter = Meter::whereKey($meter->id)->lockForUpdate()->firstOrFail();

            if (! $lockedMeter->isUnavailable()) {
                throw new MeterAssignmentException('Only an Unavailable meter can be made available. This meter is '.$lockedMeter->statusLabel()['label'].'.');
            }

            $lockedMeter->update(['status' => Meter::STATUS_AVAILABLE]);

            return $lockedMeter;
        });
    }

    /** How many more meters a kWh meter request can take. Meters returned to stock free their place. */
    public function remainingMeterCount(KwhMeterRequest $kwhMeterRequest): int
    {
        return max(0, (int) $kwhMeterRequest->quantity - $kwhMeterRequest->activeMeterAssignments()->count());
    }

    private function assignToChangeMeterRequest(Meter $meter, array $assignment): Meter
    {
        $changeMeterRequest = ChangeMeterRequest::where('control_no', $assignment['control_no'])->lockForUpdate()->first();

        if ($changeMeterRequest === null) {
            throw new MeterAssignmentException("Change meter request {$assignment['control_no']} was not found.");
        }

        if ($changeMeterRequest->status !== null) {
            throw new MeterAssignmentException("Change meter request {$changeMeterRequest->control_no} is no longer pending, so a meter cannot be assigned here.");
        }

        if ($changeMeterRequest->kwh_meter_request_id !== null) {
            throw new MeterAssignmentException("Change meter request {$changeMeterRequest->control_no} gets its meter from a kWh meter request. Assign it from the change meter request.");
        }

        if ($changeMeterRequest->new_meter_no !== null) {
            throw new MeterAssignmentException("Change meter request {$changeMeterRequest->control_no} already has meter {$changeMeterRequest->new_meter_no}.");
        }

        if ((int) $changeMeterRequest->type_of_meter !== (int) $meter->meter_type_id) {
            throw new MeterAssignmentException("Meter type mismatch: change meter request {$changeMeterRequest->control_no} needs a different meter type.");
        }

        $this->ensureControlNumberIsFree($meter, $changeMeterRequest->control_no);

        $changeMeterRequest->update(['new_meter_no' => $meter->serial_number]);

        $meter->update([
            'control_type' => Meter::CONTROL_TYPE_CHANGE_METER,
            'control_no' => $changeMeterRequest->control_no,
            'account_number' => $changeMeterRequest->account_number,
            'kwh_meter_request_id' => null,
            'status' => Meter::STATUS_ASSIGNED,
            'withdrawn_by' => $assignment['withdrawn_by'],
            'seriv_number' => $assignment['seriv_number'],
        ]);

        return $meter;
    }

    private function assignToKwhMeterRequest(Meter $meter, KwhMeterRequest $kwhMeterRequest, int $withdrawnBy, ?string $serivNumber): Meter
    {
        if ($kwhMeterRequest->approved_at === null || $kwhMeterRequest->disapproved_at !== null) {
            throw new MeterAssignmentException("kWh meter request {$kwhMeterRequest->control_no} is not approved.");
        }

        if ($kwhMeterRequest->is_liquidated) {
            throw new MeterAssignmentException("kWh meter request {$kwhMeterRequest->control_no} is already liquidated.");
        }

        if ((int) $meter->meter_type_id !== (int) $kwhMeterRequest->meter_code_id) {
            $expectedCode = $kwhMeterRequest->meterType?->meter_code ?? 'another type';
            $foundCode = $meter->meterType?->meter_code ?? 'unknown';

            throw new MeterAssignmentException("Meter type mismatch: kWh meter request {$kwhMeterRequest->control_no} needs {$expectedCode}, this meter is {$foundCode}.");
        }

        if ($this->remainingMeterCount($kwhMeterRequest) === 0) {
            throw new MeterAssignmentException("kWh meter request {$kwhMeterRequest->control_no} already has all {$kwhMeterRequest->quantity} of its meters.");
        }

        if (KwhMeterRequestSerialNumber::active()->where('meter_id', $meter->id)->exists()) {
            throw new MeterAssignmentException("Meter {$meter->serial_number} is already on a kWh meter request.");
        }

        KwhMeterRequestSerialNumber::create([
            'kwh_meter_request_id' => $kwhMeterRequest->id,
            'meter_id' => $meter->id,
            'status' => 0,
        ]);

        $meter->update([
            'control_type' => Meter::CONTROL_TYPE_KWH_METER_REQUEST,
            'control_no' => $kwhMeterRequest->control_no,
            'account_number' => null,
            'kwh_meter_request_id' => $kwhMeterRequest->id,
            'status' => Meter::STATUS_ASSIGNED,
            'withdrawn_by' => $withdrawnBy,
            'seriv_number' => $serivNumber,
        ]);

        return $meter;
    }

    private function assignToNewConnection(Meter $meter, array $assignment): Meter
    {
        $this->ensureControlNumberIsFree($meter, (string) $assignment['control_no']);

        $meter->update([
            'control_type' => Meter::CONTROL_TYPE_NEW_CONNECTION,
            'control_no' => $assignment['control_no'],
            'account_number' => $assignment['account_number'] ?? null,
            'kwh_meter_request_id' => null,
            'status' => Meter::STATUS_ASSIGNED,
            'withdrawn_by' => $assignment['withdrawn_by'],
            'seriv_number' => $assignment['seriv_number'],
        ]);

        return $meter;
    }

    private function releaseFromChangeMeterRequest(Meter $meter): void
    {
        $changeMeterRequest = ChangeMeterRequest::where('control_no', $meter->control_no)->lockForUpdate()->first();

        if ($changeMeterRequest === null) {
            return;
        }

        if ($changeMeterRequest->isDispatched() || $changeMeterRequest->isCompleted()) {
            throw new MeterAssignmentException("Change meter request {$changeMeterRequest->control_no} is already dispatched or completed, so its meter cannot be returned.");
        }

        if ($changeMeterRequest->new_meter_no === $meter->serial_number) {
            $changeMeterRequest->update(['new_meter_no' => null]);
        }
    }

    private function putBackInStock(Meter $meter): void
    {
        $meter->update([
            'control_type' => null,
            'control_no' => null,
            'account_number' => null,
            'kwh_meter_request_id' => null,
            'status' => Meter::STATUS_AVAILABLE,
        ]);
    }

    private function lockAvailableMeter(int $meterId): Meter
    {
        $meter = Meter::whereKey($meterId)->lockForUpdate()->firstOrFail();

        if (! $meter->isAvailable()) {
            throw new MeterAssignmentException("Meter {$meter->serial_number} is not available (it is {$meter->statusLabel()['label']}).");
        }

        return $meter;
    }

    private function lockKwhMeterRequest(int $kwhMeterRequestId): KwhMeterRequest
    {
        $kwhMeterRequest = KwhMeterRequest::whereKey($kwhMeterRequestId)->lockForUpdate()->first();

        if ($kwhMeterRequest === null) {
            throw new MeterAssignmentException('That kWh meter request was not found.');
        }

        return $kwhMeterRequest;
    }

    private function ensureControlNumberIsFree(Meter $meter, string $controlNo): void
    {
        $otherMeter = Meter::where('control_no', $controlNo)->whereKeyNot($meter->id)->first();

        if ($otherMeter !== null) {
            throw new MeterAssignmentException("Control number {$controlNo} is already on another meter (serial no. {$otherMeter->serial_number}).");
        }
    }
}
