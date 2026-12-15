<?php

namespace App\Services\KwhMeterRequest;

use App\Models\KwhMeterRequest;
use App\Models\Pending;

/**
 * Keeps the Pending page rows of a KWH meter request in step with the request:
 * the approval by the chosen approver, then the 3-step liquidation
 * (checked by warehouse, audited by IAD, approved by the manager).
 */
class KwhMeterRequestPendingService
{
    public const TABLE_NAME = 'kwh_meter_requests';

    public const TRANSACTION_REQUEST = 'KWH Meter Request';

    public const TRANSACTION_LIQUIDATION = 'KWH Meter Request Liquidation';

    public const LIQUIDATION_STEP_CHECK = 1;

    public const LIQUIDATION_STEP_AUDIT = 2;

    public const LIQUIDATION_STEP_APPROVE = 3;

    public function requestSubmitted(KwhMeterRequest $kwhMeterRequest): Pending
    {
        return $this->createRow($kwhMeterRequest, self::TRANSACTION_REQUEST, (int) $kwhMeterRequest->user_id, (int) $kwhMeterRequest->approved_by, 1);
    }

    /** The requester or approver was changed while waiting: the waiting row follows. */
    public function requestEdited(KwhMeterRequest $kwhMeterRequest): void
    {
        $waitingRow = $this->waitingRows($kwhMeterRequest, self::TRANSACTION_REQUEST)->first();

        if ($waitingRow === null) {
            $this->requestSubmitted($kwhMeterRequest);

            return;
        }

        $waitingRow->update([
            'sender_user_id' => $kwhMeterRequest->user_id,
            'recipient_user_id' => $kwhMeterRequest->approved_by,
        ]);
    }

    public function liquidationSubmitted(KwhMeterRequest $kwhMeterRequest): Pending
    {
        return $this->createRow(
            $kwhMeterRequest,
            self::TRANSACTION_LIQUIDATION,
            (int) $kwhMeterRequest->user_id,
            (int) $kwhMeterRequest->checked_by,
            self::LIQUIDATION_STEP_CHECK,
        );
    }

    /** After a liquidation step is approved, the next approver gets their row. */
    public function sendLiquidationToStep(KwhMeterRequest $kwhMeterRequest, int $senderUserId, int $approvalStep): Pending
    {
        $recipientUserId = match ($approvalStep) {
            self::LIQUIDATION_STEP_AUDIT => (int) $kwhMeterRequest->audited_by,
            self::LIQUIDATION_STEP_APPROVE => (int) $kwhMeterRequest->approved_liquidation_by,
        };

        return $this->createRow($kwhMeterRequest, self::TRANSACTION_LIQUIDATION, $senderUserId, $recipientUserId, $approvalStep);
    }

    public function hasWaitingLiquidation(KwhMeterRequest $kwhMeterRequest): bool
    {
        return $this->waitingRows($kwhMeterRequest, self::TRANSACTION_LIQUIDATION)->exists();
    }

    public function removeAll(KwhMeterRequest $kwhMeterRequest): void
    {
        Pending::where('table_name', self::TABLE_NAME)->where('table_id', $kwhMeterRequest->id)->delete();
    }

    private function createRow(KwhMeterRequest $kwhMeterRequest, string $transaction, int $senderUserId, int $recipientUserId, int $approvalStep): Pending
    {
        return Pending::create([
            'transaction' => $transaction,
            'table_name' => self::TABLE_NAME,
            'url' => route('kwh-meter-request.show', $kwhMeterRequest),
            'table_id' => $kwhMeterRequest->id,
            'sender_user_id' => $senderUserId,
            'recipient_user_id' => $recipientUserId,
            'approval_step' => $approvalStep,
            'status' => Pending::STATUS_PENDING,
        ]);
    }

    private function waitingRows(KwhMeterRequest $kwhMeterRequest, string $transaction)
    {
        return Pending::where('table_name', self::TABLE_NAME)
            ->where('table_id', $kwhMeterRequest->id)
            ->where('transaction', $transaction)
            ->waiting();
    }
}
