<?php

namespace App\Services\MaterialRequisitionForm;

use App\Models\DataManagement\StockedItem;
use App\Models\DataManagement\Structure;
use App\Models\MaterialRequisitionForm;
use App\Models\MaterialRequisitionFormItems;
use App\Models\Temporary\TempMaterialRequisitionFormItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The item list of an MRF being edited, or the user's draft item list while creating a new MRF.
 * Every change is limited to that one list, so a user can never touch another user's draft or another MRF.
 */
class MaterialRequisitionFormItemList
{
    private function __construct(
        private readonly ?MaterialRequisitionForm $materialRequisitionForm,
        private readonly ?int $draftOwnerUserId,
    ) {
    }

    public static function forForm(MaterialRequisitionForm $materialRequisitionForm): self
    {
        return new self($materialRequisitionForm, null);
    }

    public static function forDraftOf(int $userId): self
    {
        return new self(null, $userId);
    }

    public function materialRequisitionForm(): ?MaterialRequisitionForm
    {
        return $this->materialRequisitionForm;
    }

    public function items(): Collection
    {
        return $this->query()->with('item')->orderByDesc('id')->get();
    }

    /** Adds one of the Prism item, or one more if it is already in the list. */
    public function add(StockedItem $stockedItem): void
    {
        $this->addQuantity($stockedItem, 1, (float) ($stockedItem->price ?? 0));
    }

    /** Adds every item of a structure with the structure's quantities and costs. */
    public function addStructure(Structure $structure): void
    {
        DB::transaction(function () use ($structure) {
            foreach ($structure->structureItems()->with('item')->get() as $structureItem) {
                if ($structureItem->item === null) {
                    continue;
                }

                $this->addQuantity($structureItem->item, (int) $structureItem->quantity, (float) $structureItem->unit_cost);
            }
        });
    }

    public function updateQuantity(int $rowId, int $quantity): void
    {
        $this->findRow($rowId)->update(['quantity' => $quantity]);
    }

    public function remove(int $rowId): void
    {
        $this->findRow($rowId)->delete();
    }

    /** Copies the user's draft items onto a new MRF, then clears the draft. */
    public static function moveDraftOnto(MaterialRequisitionForm $materialRequisitionForm, int $userId): void
    {
        $draftItems = TempMaterialRequisitionFormItem::with('item')->where('user_id', $userId)->orderBy('id')->get();

        foreach ($draftItems as $draftItem) {
            $materialRequisitionForm->items()->create([
                'nea_code' => $draftItem->nea_code ?: $draftItem->item?->code,
                'item_id' => $draftItem->item_id,
                'quantity' => $draftItem->quantity,
                'unit_cost' => $draftItem->unit_cost,
            ]);
        }

        TempMaterialRequisitionFormItem::where('user_id', $userId)->delete();
    }

    private function addQuantity(StockedItem $stockedItem, int $quantity, float $unitCost): void
    {
        $existingRow = $this->query()->where('item_id', $stockedItem->id)->first();

        if ($existingRow !== null) {
            $existingRow->increment('quantity', $quantity);

            return;
        }

        $this->query()->create([
            'item_id' => $stockedItem->id,
            'nea_code' => $stockedItem->code,
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
        ] + $this->ownerAttributes());
    }

    private function findRow(int $rowId): Model
    {
        return $this->query()->findOrFail($rowId);
    }

    private function query(): Builder
    {
        if ($this->materialRequisitionForm !== null) {
            return MaterialRequisitionFormItems::where('material_requisition_form_id', $this->materialRequisitionForm->id);
        }

        return TempMaterialRequisitionFormItem::where('user_id', $this->draftOwnerUserId);
    }

    private function ownerAttributes(): array
    {
        return $this->materialRequisitionForm !== null
            ? ['material_requisition_form_id' => $this->materialRequisitionForm->id]
            : ['user_id' => $this->draftOwnerUserId, 'material_requisition_form_id' => 0];
    }
}
