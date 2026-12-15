<?php

namespace App\Services\MaterialRequisitionForm;

use App\Exceptions\Pending\PendingActionRefused;
use App\Models\MaterialRequisitionForm;
use App\Models\Pending;
use App\Models\User;

/** Keeps the Pending rows of an MRF (request approval and liquidation approval) in step with the MRF. */
class MaterialRequisitionFormPendingService
{
    public const TRANSACTION_REQUEST = 'Material Requisition Form';

    public const TRANSACTION_LIQUIDATION = 'Material Requisition Form Liquidation';

    public const LIQUIDATION_STEP_CONFIRM = 1;

    public const LIQUIDATION_STEP_AUDIT = 2;

    private const TABLE_NAME = 'material_requisition_forms';

    /** A new MRF goes to the approver the requester picked. */
    public function requestSubmitted(MaterialRequisitionForm $materialRequisitionForm): Pending
    {
        return $this->createRow(
            $materialRequisitionForm,
            self::TRANSACTION_REQUEST,
            route('material-requisition-form.edit', $materialRequisitionForm->id),
            (int) $materialRequisitionForm->requested_id,
            (int) $materialRequisitionForm->approved_id,
            1,
        );
    }

    /** The requester picked another approver while the MRF is still waiting. */
    public function approverChanged(MaterialRequisitionForm $materialRequisitionForm): void
    {
        if ((int) $materialRequisitionForm->status !== MaterialRequisitionForm::STATUS_PENDING) {
            return;
        }

        $waitingRequestRow = $this->waitingRows($materialRequisitionForm, self::TRANSACTION_REQUEST)->first();

        if ($waitingRequestRow) {
            $waitingRequestRow->update(['recipient_user_id' => $materialRequisitionForm->approved_id]);
        } else {
            $this->requestSubmitted($materialRequisitionForm);
        }
    }

    public function removeAll(MaterialRequisitionForm $materialRequisitionForm): void
    {
        Pending::where('table_name', self::TABLE_NAME)->where('table_id', $materialRequisitionForm->id)->delete();
    }

    /** The requester liquidated the MRF: step 1 goes to the configured warehouse custodian. Both approvers must be set, so it cannot get stuck at step 2. */
    public function liquidationSubmitted(MaterialRequisitionForm $materialRequisitionForm): Pending
    {
        $this->ensureLiquidationApproversAreSet();
        $confirmerUserId = $this->liquidationApproverId('confirmer_user_id', 'MRF_LIQUIDATION_CONFIRMER_USER_ID');

        $this->waitingRows($materialRequisitionForm, self::TRANSACTION_LIQUIDATION)->delete();

        return $this->createLiquidationRow($materialRequisitionForm, (int) $materialRequisitionForm->liquidated_id, $confirmerUserId, self::LIQUIDATION_STEP_CONFIRM);
    }

    /** The custodian confirmed: step 2 goes to the configured auditor. */
    public function sendLiquidationToAuditor(MaterialRequisitionForm $materialRequisitionForm, User $sender): Pending
    {
        $auditorUserId = $this->liquidationApproverId('auditor_user_id', 'MRF_LIQUIDATION_AUDITOR_USER_ID');

        return $this->createLiquidationRow($materialRequisitionForm, (int) $sender->id, $auditorUserId, self::LIQUIDATION_STEP_AUDIT);
    }

    /** Throws when the approver id is missing or not a user, so the caller's transaction rolls back. */
    public function ensureLiquidationApproversAreSet(): void
    {
        $this->liquidationApproverId('confirmer_user_id', 'MRF_LIQUIDATION_CONFIRMER_USER_ID');
        $this->liquidationApproverId('auditor_user_id', 'MRF_LIQUIDATION_AUDITOR_USER_ID');
    }

    /**
     * Creates the missing Pending rows for MRFs that were already waiting before the Pending page handled MRFs.
     * Safe to run more than once.
     *
     * @return array{requests: int, liquidation_confirmations: int, liquidation_audits: int, skipped_without_approver: int}
     */
    public function backfillWaitingApprovals(): array
    {
        $counts = ['requests' => 0, 'liquidation_confirmations' => 0, 'liquidation_audits' => 0, 'skipped_without_approver' => 0];

        $waitingStatuses = [
            MaterialRequisitionForm::STATUS_PENDING,
            MaterialRequisitionForm::STATUS_LIQUIDATED,
            MaterialRequisitionForm::STATUS_LIQUIDATION_CONFIRMED,
        ];

        MaterialRequisitionForm::whereIn('status', $waitingStatuses)->orderBy('id')->each(function (MaterialRequisitionForm $materialRequisitionForm) use (&$counts) {
            [$transaction, $countKey] = match ((int) $materialRequisitionForm->status) {
                MaterialRequisitionForm::STATUS_PENDING => [self::TRANSACTION_REQUEST, 'requests'],
                MaterialRequisitionForm::STATUS_LIQUIDATED => [self::TRANSACTION_LIQUIDATION, 'liquidation_confirmations'],
                default => [self::TRANSACTION_LIQUIDATION, 'liquidation_audits'],
            };

            if ($this->waitingRows($materialRequisitionForm, $transaction)->exists()) {
                return;
            }

            $recipientUserId = match ($countKey) {
                'requests' => $materialRequisitionForm->approved_id,
                'liquidation_confirmations' => $this->configuredUserId('confirmer_user_id'),
                default => $this->configuredUserId('auditor_user_id'),
            };

            if (! $recipientUserId) {
                $counts['skipped_without_approver']++;

                return;
            }

            match ($countKey) {
                'requests' => $this->requestSubmitted($materialRequisitionForm),
                'liquidation_confirmations' => $this->createLiquidationRow($materialRequisitionForm, (int) $materialRequisitionForm->liquidated_id, $recipientUserId, self::LIQUIDATION_STEP_CONFIRM),
                default => $this->createLiquidationRow($materialRequisitionForm, (int) $materialRequisitionForm->confirmed_by, $recipientUserId, self::LIQUIDATION_STEP_AUDIT),
            };

            $counts[$countKey]++;
        });

        return $counts;
    }

    private function createLiquidationRow(MaterialRequisitionForm $materialRequisitionForm, int $senderUserId, int $recipientUserId, int $approvalStep): Pending
    {
        return $this->createRow(
            $materialRequisitionForm,
            self::TRANSACTION_LIQUIDATION,
            route('mrfLiquidationApprovalView', $materialRequisitionForm->id),
            $senderUserId,
            $recipientUserId,
            $approvalStep,
        );
    }

    private function createRow(MaterialRequisitionForm $materialRequisitionForm, string $transaction, string $url, int $senderUserId, int $recipientUserId, int $approvalStep): Pending
    {
        return Pending::create([
            'transaction' => $transaction,
            'table_name' => self::TABLE_NAME,
            'url' => $url,
            'table_id' => $materialRequisitionForm->id,
            'sender_user_id' => $senderUserId,
            'recipient_user_id' => $recipientUserId,
            'approval_step' => $approvalStep,
            'status' => Pending::STATUS_PENDING,
        ]);
    }

    private function waitingRows(MaterialRequisitionForm $materialRequisitionForm, string $transaction)
    {
        return Pending::where('table_name', self::TABLE_NAME)
            ->where('table_id', $materialRequisitionForm->id)
            ->where('transaction', $transaction)
            ->waiting();
    }

    private function liquidationApproverId(string $configKey, string $envName): int
    {
        $userId = $this->configuredUserId($configKey);

        if (! $userId) {
            throw new PendingActionRefused("The MRF liquidation approver is not set up yet. Please ask the administrator to set {$envName}.");
        }

        return $userId;
    }

    /** The configured approver's user id, or null when it is missing or not an existing user. */
    private function configuredUserId(string $configKey): ?int
    {
        $userId = (int) config("material_requisition_form.liquidation_approvers.{$configKey}");

        return $userId > 0 && User::whereKey($userId)->exists() ? $userId : null;
    }
}
