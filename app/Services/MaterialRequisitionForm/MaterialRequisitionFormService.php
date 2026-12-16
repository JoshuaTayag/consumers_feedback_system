<?php

namespace App\Services\MaterialRequisitionForm;

use App\Exceptions\Pending\PendingActionRefused;
use App\Models\MaterialRequisitionForm;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Saving, changing, liquidating and deleting MRFs, each with its photos and Pending rows. */
class MaterialRequisitionFormService
{
    public function __construct(
        private readonly MaterialRequisitionFormPendingService $materialRequisitionFormPendingService,
        private readonly MaterialRequisitionFormImageStorage $imageStorage,
    ) {
    }

    /**
     * Saves a new MRF with the requester's draft items and "before" photos, and sends it to the approver.
     *
     * @param  UploadedFile[]  $beforeImages
     */
    public function create(User $requester, array $formAttributes, array $beforeImages): MaterialRequisitionForm
    {
        $savedImagePaths = [];

        try {
            return DB::transaction(function () use ($requester, $formAttributes, $beforeImages, &$savedImagePaths) {
                $materialRequisitionForm = MaterialRequisitionForm::create($formAttributes + [
                    'status' => MaterialRequisitionForm::STATUS_PENDING,
                    'requested_id' => $requester->id,
                    'requested_by' => now(),
                ]);

                MaterialRequisitionFormItemList::moveDraftOnto($materialRequisitionForm, $requester->id);

                $savedImagePaths = $this->imageStorage->store($materialRequisitionForm, $beforeImages);
                $this->addImageRows($materialRequisitionForm, $requester, MaterialRequisitionForm::IMAGE_BEFORE, $savedImagePaths);

                $this->materialRequisitionFormPendingService->requestSubmitted($materialRequisitionForm);

                return $materialRequisitionForm;
            });
        } catch (Throwable $exception) {
            $this->imageStorage->delete($savedImagePaths);

            throw $exception;
        }
    }

    /**
     * Changes an MRF still waiting for approval. New "before" photos replace the old ones.
     *
     * @param  UploadedFile[]  $beforeImages
     */
    public function update(MaterialRequisitionForm $materialRequisitionForm, User $requester, array $formAttributes, array $beforeImages): void
    {
        $savedImagePaths = [];

        try {
            $replacedImagePaths = DB::transaction(function () use ($materialRequisitionForm, $requester, $formAttributes, $beforeImages, &$savedImagePaths) {
                $lockedForm = $this->lockWaitingForApproval($materialRequisitionForm);

                $lockedForm->fill($formAttributes)->save();

                if ($lockedForm->wasChanged('approved_id')) {
                    $this->materialRequisitionFormPendingService->approverChanged($lockedForm);
                }

                if ($beforeImages === []) {
                    return [];
                }

                $savedImagePaths = $this->imageStorage->store($lockedForm, $beforeImages);

                return $this->replaceImageRows($lockedForm, $requester, MaterialRequisitionForm::IMAGE_BEFORE, $savedImagePaths);
            });
        } catch (Throwable $exception) {
            $this->imageStorage->delete($savedImagePaths);

            throw $exception;
        }

        $this->imageStorage->delete($replacedImagePaths);
    }

    /**
     * The requester reports what was used: used quantity per item, MCRT/MST numbers and "after" photos.
     * The liquidation then goes to the configured approvers.
     *
     * @param  array<int, int>  $usedQuantitiesByItemId
     * @param  UploadedFile[]  $afterImages
     */
    public function liquidate(MaterialRequisitionForm $materialRequisitionForm, User $requester, array $liquidationAttributes, array $usedQuantitiesByItemId, array $afterImages): void
    {
        $this->materialRequisitionFormPendingService->ensureLiquidationApproversAreSet();

        $savedImagePaths = [];

        try {
            $replacedImagePaths = DB::transaction(function () use ($materialRequisitionForm, $requester, $liquidationAttributes, $usedQuantitiesByItemId, $afterImages, &$savedImagePaths) {
                $lockedForm = MaterialRequisitionForm::lockForUpdate()->findOrFail($materialRequisitionForm->id);

                if (! $lockedForm->isForLiquidation()) {
                    throw new PendingActionRefused('This MRF is not waiting for liquidation anymore.', 409);
                }

                foreach ($lockedForm->items as $requisitionItem) {
                    $requisitionItem->update(['liquidation_quantity' => $usedQuantitiesByItemId[$requisitionItem->id] ?? 0]);
                }

                $lockedForm->forceFill($liquidationAttributes + [
                    'status' => MaterialRequisitionForm::STATUS_LIQUIDATED,
                    'liquidated_id' => $requester->id,
                    'liquidated_by' => now(),
                ])->save();

                $savedImagePaths = $this->imageStorage->store($lockedForm, $afterImages);
                $replacedImagePaths = $this->replaceImageRows($lockedForm, $requester, MaterialRequisitionForm::IMAGE_AFTER, $savedImagePaths);

                $this->materialRequisitionFormPendingService->liquidationSubmitted($lockedForm);

                return $replacedImagePaths;
            });
        } catch (Throwable $exception) {
            $this->imageStorage->delete($savedImagePaths);

            throw $exception;
        }

        $this->imageStorage->delete($replacedImagePaths);
    }

    /** Deletes an MRF still waiting for approval, with its items, photos and Pending rows. */
    public function delete(MaterialRequisitionForm $materialRequisitionForm): void
    {
        $deletedImagePaths = DB::transaction(function () use ($materialRequisitionForm) {
            $lockedForm = $this->lockWaitingForApproval($materialRequisitionForm);
            $imagePaths = $lockedForm->images()->pluck('image_path')->all();

            $lockedForm->items()->delete();
            $lockedForm->images()->delete();
            $this->materialRequisitionFormPendingService->removeAll($lockedForm);
            $lockedForm->delete();

            return $imagePaths;
        });

        $this->imageStorage->delete($deletedImagePaths);
    }

    private function lockWaitingForApproval(MaterialRequisitionForm $materialRequisitionForm): MaterialRequisitionForm
    {
        $lockedForm = MaterialRequisitionForm::lockForUpdate()->findOrFail($materialRequisitionForm->id);

        if (! $lockedForm->isWaitingForApproval()) {
            throw new PendingActionRefused('Only an MRF still waiting for approval can be changed or deleted.', 409);
        }

        return $lockedForm;
    }

    /** @param  string[]  $imagePaths */
    private function addImageRows(MaterialRequisitionForm $materialRequisitionForm, User $uploader, string $imageType, array $imagePaths): void
    {
        foreach ($imagePaths as $imagePath) {
            $materialRequisitionForm->images()->create([
                'user_id' => $uploader->id,
                'image_path' => $imagePath,
                'type' => $imageType,
            ]);
        }
    }

    /**
     * @param  string[]  $newImagePaths
     * @return string[] the paths of the replaced photos, to delete once the change is saved
     */
    private function replaceImageRows(MaterialRequisitionForm $materialRequisitionForm, User $uploader, string $imageType, array $newImagePaths): array
    {
        $replacedImageRows = $materialRequisitionForm->images()->where('type', $imageType)->get();

        $materialRequisitionForm->images()->whereKey($replacedImageRows->modelKeys())->delete();
        $this->addImageRows($materialRequisitionForm, $uploader, $imageType, $newImagePaths);

        return $replacedImageRows->pluck('image_path')->all();
    }
}
