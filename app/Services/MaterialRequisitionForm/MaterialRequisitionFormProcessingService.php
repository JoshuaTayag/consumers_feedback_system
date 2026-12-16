<?php

namespace App\Services\MaterialRequisitionForm;

use App\Exceptions\Pending\PendingActionRefused;
use App\Models\MaterialRequisitionForm;
use App\Models\MaterialRequisitionFormLiquidation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * CETD processing of an approved MRF, done from the Pending page:
 * step 1 the request type assigner (CETD SPRC) sets the request type,
 * step 2 the processor (CETD) assigns the WO no., MRV and SERIV numbers.
 */
class MaterialRequisitionFormProcessingService
{
    public function __construct(
        private readonly MaterialRequisitionFormPendingService $materialRequisitionFormPendingService,
        private readonly MaterialRequisitionFormConfiguredUsers $configuredUsers,
    ) {
    }

    /** The processing step the MRF is waiting for, or null when it is not waiting for CETD. */
    public function waitingStepOf(MaterialRequisitionForm $materialRequisitionForm): ?int
    {
        if (! $materialRequisitionForm->isApproved()) {
            return null;
        }

        return $materialRequisitionForm->req_type
            ? MaterialRequisitionFormPendingService::PROCESSING_STEP_REFERENCES
            : MaterialRequisitionFormPendingService::PROCESSING_STEP_REQUEST_TYPE;
    }

    /** True when the user is the configured person for the step the MRF is waiting for. */
    public function canProcessNow(MaterialRequisitionForm $materialRequisitionForm, User $user): bool
    {
        return match ($this->waitingStepOf($materialRequisitionForm)) {
            MaterialRequisitionFormPendingService::PROCESSING_STEP_REQUEST_TYPE => $this->configuredUsers->requestTypeAssignerId() === $user->id,
            MaterialRequisitionFormPendingService::PROCESSING_STEP_REFERENCES => $this->configuredUsers->processorId() === $user->id,
            default => false,
        } && $user->can('material-requisition-form-process');
    }

    public function assignRequestType(MaterialRequisitionForm $materialRequisitionForm, User $assigner, int $requestType, ?string $workOrderNumber, ?string $cetdRemarks): void
    {
        DB::transaction(function () use ($materialRequisitionForm, $assigner, $requestType, $workOrderNumber, $cetdRemarks) {
            $lockedForm = $this->lockForStep($materialRequisitionForm, $assigner, MaterialRequisitionFormPendingService::PROCESSING_STEP_REQUEST_TYPE);

            $lockedForm->forceFill([
                'req_type' => $requestType,
                'req_type_assignee' => $assigner->id,
                'with_wo' => $workOrderNumber,
                'cetd_remarks' => $cetdRemarks,
            ])->save();

            $this->materialRequisitionFormPendingService->requestTypeAssigned($lockedForm, $assigner);
        });
    }

    /**
     * Saves the WO no. and remarks, and the MRV/SERIV numbers when given. The MRF moves to
     * "For Liquidation" (and leaves the processor's Pending list) only once a number is assigned.
     *
     * @param  string[]  $mrvNumbers
     * @param  string[]  $serivNumbers
     * @return bool true when processing is finished
     */
    public function assignReferences(MaterialRequisitionForm $materialRequisitionForm, User $processor, ?string $workOrderNumber, array $mrvNumbers, array $serivNumbers, ?string $cetdRemarks): bool
    {
        return DB::transaction(function () use ($materialRequisitionForm, $processor, $workOrderNumber, $mrvNumbers, $serivNumbers, $cetdRemarks) {
            $lockedForm = $this->lockForStep($materialRequisitionForm, $processor, MaterialRequisitionFormPendingService::PROCESSING_STEP_REFERENCES);

            $this->ensureNumbersAreFree(MaterialRequisitionFormLiquidation::TYPE_MRV, $mrvNumbers);
            $this->ensureNumbersAreFree(MaterialRequisitionFormLiquidation::TYPE_SERIV, $serivNumbers);

            $lockedForm->forceFill([
                'with_wo' => $workOrderNumber,
                'cetd_remarks' => $cetdRemarks,
            ]);

            $referencesByType = [
                MaterialRequisitionFormLiquidation::TYPE_MRV => $mrvNumbers,
                MaterialRequisitionFormLiquidation::TYPE_SERIV => $serivNumbers,
            ];

            foreach ($referencesByType as $type => $numbers) {
                foreach ($numbers as $number) {
                    $lockedForm->references()->create([
                        'user_id' => $processor->id,
                        'type' => $type,
                        'type_number' => $number,
                        'date_acted' => now(),
                        'date_finished' => now(),
                    ]);
                }
            }

            $isFinished = $mrvNumbers !== [] || $serivNumbers !== [];

            if ($isFinished) {
                $lockedForm->forceFill([
                    'status' => MaterialRequisitionForm::STATUS_FOR_LIQUIDATION,
                    'processed_id' => $processor->id,
                    'processed_by' => now(),
                ]);
            }

            $lockedForm->save();

            if ($isFinished) {
                $this->materialRequisitionFormPendingService->referencesAssigned($lockedForm);
            }

            return $isFinished;
        });
    }

    private function lockForStep(MaterialRequisitionForm $materialRequisitionForm, User $user, int $expectedStep): MaterialRequisitionForm
    {
        $lockedForm = MaterialRequisitionForm::lockForUpdate()->findOrFail($materialRequisitionForm->id);

        if ($this->waitingStepOf($lockedForm) !== $expectedStep) {
            throw new PendingActionRefused('This MRF is not waiting for this step anymore. Please refresh the page.', 409);
        }

        $configuredUserId = $expectedStep === MaterialRequisitionFormPendingService::PROCESSING_STEP_REQUEST_TYPE
            ? $this->configuredUsers->requireRequestTypeAssignerId()
            : $this->configuredUsers->requireProcessorId();

        if ($configuredUserId !== $user->id) {
            throw new PendingActionRefused('You are not the person set to process this step of the MRF.', 403);
        }

        return $lockedForm;
    }

    /** @param  string[]  $numbers */
    private function ensureNumbersAreFree(string $type, array $numbers): void
    {
        if ($numbers === []) {
            return;
        }

        $usedNumbers = MaterialRequisitionFormLiquidation::where('type', $type)
            ->whereIn('type_number', $numbers)
            ->pluck('type_number');

        if ($usedNumbers->isNotEmpty()) {
            throw new PendingActionRefused("{$type} no. {$usedNumbers->implode(', ')} is already used on another MRF.");
        }
    }
}
