<?php

namespace App\Services\MaterialRequisitionForm;

use App\Models\MaterialRequisitionForm;
use App\Models\Pending;
use App\Models\User;

/**
 * Keeps the Pending rows of an MRF in step with the MRF:
 * request approval → CETD processing (request type, then MRV/SERIV) → liquidation approval.
 */
class MaterialRequisitionFormPendingService
{
    public const TRANSACTION_REQUEST = 'Material Requisition Form';

    public const TRANSACTION_PROCESSING = 'Material Requisition Form Processing';

    public const TRANSACTION_LIQUIDATION = 'Material Requisition Form Liquidation';

    /** Processing step 1: CETD SPRC sets the request type. */
    public const PROCESSING_STEP_REQUEST_TYPE = 1;

    /** Processing step 2: CETD assigns the WO no., MRV and SERIV numbers. */
    public const PROCESSING_STEP_REFERENCES = 2;

    public const LIQUIDATION_STEP_CONFIRM = 1;

    public const LIQUIDATION_STEP_AUDIT = 2;

    private const TABLE_NAME = 'material_requisition_forms';

    public function __construct(private readonly MaterialRequisitionFormConfiguredUsers $configuredUsers)
    {
    }

    /** A new MRF goes to the approver the requester picked. */
    public function requestSubmitted(MaterialRequisitionForm $materialRequisitionForm): Pending
    {
        return $this->createRow(
            $materialRequisitionForm,
            self::TRANSACTION_REQUEST,
            (int) $materialRequisitionForm->requested_id,
            (int) $materialRequisitionForm->approved_id,
            1,
        );
    }

    /** The requester picked another approver while the MRF is still waiting. */
    public function approverChanged(MaterialRequisitionForm $materialRequisitionForm): void
    {
        if (! $materialRequisitionForm->isWaitingForApproval()) {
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

    /** Both processors must be set before an MRF is approved, so it cannot get stuck between the two steps. */
    public function ensureProcessorsAreSet(): void
    {
        $this->configuredUsers->requireRequestTypeAssignerId();
        $this->configuredUsers->requireProcessorId();
    }

    /** The approver approved the MRF: processing step 1 goes to CETD SPRC. */
    public function approvedForProcessing(MaterialRequisitionForm $materialRequisitionForm, User $approver): Pending
    {
        $this->ensureProcessorsAreSet();

        return $this->createRow(
            $materialRequisitionForm,
            self::TRANSACTION_PROCESSING,
            (int) $approver->id,
            $this->configuredUsers->requireRequestTypeAssignerId(),
            self::PROCESSING_STEP_REQUEST_TYPE,
        );
    }

    /** CETD SPRC set the request type: step 1 is done and step 2 goes to the CETD processor. */
    public function requestTypeAssigned(MaterialRequisitionForm $materialRequisitionForm, User $assigner): Pending
    {
        $processorUserId = $this->configuredUsers->requireProcessorId();

        $this->closeProcessingStep($materialRequisitionForm, self::PROCESSING_STEP_REQUEST_TYPE);

        return $this->createRow(
            $materialRequisitionForm,
            self::TRANSACTION_PROCESSING,
            (int) $assigner->id,
            $processorUserId,
            self::PROCESSING_STEP_REFERENCES,
        );
    }

    /** MRV/SERIV numbers were assigned: processing is finished. */
    public function referencesAssigned(MaterialRequisitionForm $materialRequisitionForm): void
    {
        $this->closeProcessingStep($materialRequisitionForm, self::PROCESSING_STEP_REFERENCES);
    }

    /** The requester liquidated the MRF: step 1 goes to the configured warehouse custodian. Both approvers must be set, so it cannot get stuck at step 2. */
    public function liquidationSubmitted(MaterialRequisitionForm $materialRequisitionForm): Pending
    {
        $this->ensureLiquidationApproversAreSet();

        $this->waitingRows($materialRequisitionForm, self::TRANSACTION_LIQUIDATION)->delete();

        return $this->createRow(
            $materialRequisitionForm,
            self::TRANSACTION_LIQUIDATION,
            (int) $materialRequisitionForm->liquidated_id,
            $this->configuredUsers->requireLiquidationConfirmerId(),
            self::LIQUIDATION_STEP_CONFIRM,
        );
    }

    /** The custodian confirmed: step 2 goes to the configured auditor. */
    public function sendLiquidationToAuditor(MaterialRequisitionForm $materialRequisitionForm, User $sender): Pending
    {
        return $this->createRow(
            $materialRequisitionForm,
            self::TRANSACTION_LIQUIDATION,
            (int) $sender->id,
            $this->configuredUsers->requireLiquidationAuditorId(),
            self::LIQUIDATION_STEP_AUDIT,
        );
    }

    /** Throws when an approver id is missing or not a user, so the caller's transaction rolls back. */
    public function ensureLiquidationApproversAreSet(): void
    {
        $this->configuredUsers->requireLiquidationConfirmerId();
        $this->configuredUsers->requireLiquidationAuditorId();
    }

    /**
     * Creates the missing Pending rows for MRFs that were already waiting before the Pending page handled them.
     * Safe to run more than once.
     *
     * @return array<string, int>
     */
    public function backfillWaitingApprovals(): array
    {
        $counts = [
            'requests' => 0,
            'processing_request_types' => 0,
            'processing_references' => 0,
            'liquidation_confirmations' => 0,
            'liquidation_audits' => 0,
            'skipped_without_recipient' => 0,
        ];

        $waitingStatuses = [
            MaterialRequisitionForm::STATUS_PENDING,
            MaterialRequisitionForm::STATUS_APPROVED,
            MaterialRequisitionForm::STATUS_LIQUIDATED,
            MaterialRequisitionForm::STATUS_LIQUIDATION_CONFIRMED,
        ];

        MaterialRequisitionForm::whereIn('status', $waitingStatuses)->orderBy('id')->each(function (MaterialRequisitionForm $materialRequisitionForm) use (&$counts) {
            [$transaction, $step, $countKey, $senderUserId, $recipientUserId] = $this->waitingStepOf($materialRequisitionForm);

            if ($this->waitingRows($materialRequisitionForm, $transaction)->exists()) {
                return;
            }

            if (! $recipientUserId) {
                $counts['skipped_without_recipient']++;

                return;
            }

            $this->createRow($materialRequisitionForm, $transaction, (int) $senderUserId, $recipientUserId, $step);
            $counts[$countKey]++;
        });

        return $counts;
    }

    /** @return array{0: string, 1: int, 2: string, 3: ?int, 4: ?int} transaction, step, count key, sender and recipient */
    private function waitingStepOf(MaterialRequisitionForm $materialRequisitionForm): array
    {
        return match ((int) $materialRequisitionForm->status) {
            MaterialRequisitionForm::STATUS_PENDING => [
                self::TRANSACTION_REQUEST, 1, 'requests',
                $materialRequisitionForm->requested_id, $materialRequisitionForm->approved_id ? (int) $materialRequisitionForm->approved_id : null,
            ],
            MaterialRequisitionForm::STATUS_APPROVED => $materialRequisitionForm->req_type
                ? [
                    self::TRANSACTION_PROCESSING, self::PROCESSING_STEP_REFERENCES, 'processing_references',
                    $materialRequisitionForm->req_type_assignee ?? $materialRequisitionForm->approved_id, $this->configuredUsers->processorId(),
                ]
                : [
                    self::TRANSACTION_PROCESSING, self::PROCESSING_STEP_REQUEST_TYPE, 'processing_request_types',
                    $materialRequisitionForm->approved_id, $this->configuredUsers->requestTypeAssignerId(),
                ],
            MaterialRequisitionForm::STATUS_LIQUIDATED => [
                self::TRANSACTION_LIQUIDATION, self::LIQUIDATION_STEP_CONFIRM, 'liquidation_confirmations',
                $materialRequisitionForm->liquidated_id, $this->configuredUsers->liquidationConfirmerId(),
            ],
            default => [
                self::TRANSACTION_LIQUIDATION, self::LIQUIDATION_STEP_AUDIT, 'liquidation_audits',
                $materialRequisitionForm->confirmed_by, $this->configuredUsers->liquidationAuditorId(),
            ],
        };
    }

    private function closeProcessingStep(MaterialRequisitionForm $materialRequisitionForm, int $step): void
    {
        $this->waitingRows($materialRequisitionForm, self::TRANSACTION_PROCESSING)
            ->where('approval_step', $step)
            ->update(['status' => Pending::STATUS_APPROVED]);
    }

    private function createRow(MaterialRequisitionForm $materialRequisitionForm, string $transaction, int $senderUserId, int $recipientUserId, int $step): Pending
    {
        return Pending::create([
            'transaction' => $transaction,
            'table_name' => self::TABLE_NAME,
            'url' => $this->urlFor($materialRequisitionForm, $transaction),
            'table_id' => $materialRequisitionForm->id,
            'sender_user_id' => $senderUserId,
            'recipient_user_id' => $recipientUserId,
            'approval_step' => $step,
            'status' => Pending::STATUS_PENDING,
        ]);
    }

    private function urlFor(MaterialRequisitionForm $materialRequisitionForm, string $transaction): string
    {
        return $transaction === self::TRANSACTION_LIQUIDATION
            ? route('mrfLiquidationApprovalView', $materialRequisitionForm->id)
            : route('material-requisition-form.edit', $materialRequisitionForm->id);
    }

    private function waitingRows(MaterialRequisitionForm $materialRequisitionForm, string $transaction)
    {
        return Pending::where('table_name', self::TABLE_NAME)
            ->where('table_id', $materialRequisitionForm->id)
            ->where('transaction', $transaction)
            ->waiting();
    }
}
