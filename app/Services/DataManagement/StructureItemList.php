<?php

namespace App\Services\DataManagement;

use App\Models\DataManagement\StockedItem;
use App\Models\DataManagement\Structure;
use App\Models\DataManagement\StructureItem;
use App\Models\Temporary\TempStructureItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The item list of a structure being edited, or the user's draft item list
 * while creating a new structure. Every change is limited to that one list,
 * so a user can never touch another user's draft or another structure.
 */
class StructureItemList
{
    private function __construct(
        private readonly ?Structure $structure,
        private readonly ?int $draftOwnerUserId,
    ) {
    }

    public static function forStructure(Structure $structure): self
    {
        return new self($structure, null);
    }

    public static function forDraftOf(int $userId): self
    {
        return new self(null, $userId);
    }

    public function structure(): ?Structure
    {
        return $this->structure;
    }

    public function items(): Collection
    {
        return $this->query()->with('item')->orderByDesc('id')->get();
    }

    /**
     * Adds one of the Prism item, or one more if it is already in the list.
     */
    public function add(StockedItem $stockedItem): void
    {
        $existingRow = $this->query()->where('item_id', $stockedItem->id)->first();

        if ($existingRow !== null) {
            $existingRow->increment('quantity');

            return;
        }

        $this->query()->create([
            'item_id' => $stockedItem->id,
            'quantity' => 1,
            'unit_cost' => $stockedItem->price ?? 0,
        ] + $this->ownerAttributes());
    }

    public function updateQuantity(int $rowId, int $quantity): void
    {
        $this->findRow($rowId)->update(['quantity' => $quantity]);
    }

    public function updateUnitCost(int $rowId, float $unitCost): void
    {
        $this->findRow($rowId)->update(['unit_cost' => $unitCost]);
    }

    public function remove(int $rowId): void
    {
        $this->findRow($rowId)->delete();
    }

    /**
     * Saves a new structure with the user's draft items, then clears the draft.
     */
    public static function createStructureFromDraft(array $structureAttributes, int $userId): Structure
    {
        return DB::transaction(function () use ($structureAttributes, $userId) {
            $structure = Structure::create($structureAttributes);
            $draftItems = TempStructureItem::where('user_id', $userId)->get();

            foreach ($draftItems as $draftItem) {
                $structure->structureItems()->create([
                    'item_id' => $draftItem->item_id,
                    'unit_cost' => $draftItem->unit_cost,
                    'quantity' => $draftItem->quantity,
                ]);
            }

            TempStructureItem::where('user_id', $userId)->delete();

            return $structure;
        });
    }

    private function findRow(int $rowId): Model
    {
        return $this->query()->findOrFail($rowId);
    }

    private function query(): Builder
    {
        if ($this->structure !== null) {
            return StructureItem::where('structure_id', $this->structure->id);
        }

        return TempStructureItem::where('user_id', $this->draftOwnerUserId);
    }

    private function ownerAttributes(): array
    {
        return $this->structure !== null
            ? ['structure_id' => $this->structure->id]
            : ['user_id' => $this->draftOwnerUserId];
    }
}
