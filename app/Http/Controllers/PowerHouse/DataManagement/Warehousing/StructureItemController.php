<?php

namespace App\Http\Controllers\PowerHouse\DataManagement\Warehousing;

use App\Http\Controllers\Controller;
use App\Models\DataManagement\StockedItem;
use App\Models\DataManagement\Structure;
use App\Services\DataManagement\StructureItemList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Inline editing of a structure's item list (AJAX). With a structure_id the
 * request changes that structure (needs structure-edit); without one it
 * changes the user's own draft for a new structure (needs structure-create).
 */
class StructureItemController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:structure-create|structure-edit', ['except' => ['searchPrismItems']]);
    }

    public function add(Request $request): View
    {
        $validated = $request->validate(['item_id' => ['required', 'string']]);
        $structureItemList = $this->resolveItemList($request);

        $structureItemList->add(StockedItem::findOrFail($validated['item_id']));

        return $this->renderItemRows($structureItemList);
    }

    public function updateQuantity(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pk' => ['required', 'integer'],
            'value' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);

        $this->resolveItemList($request)->updateQuantity((int) $validated['pk'], (int) $validated['value']);

        return response()->json(['success' => true]);
    }

    public function updateUnitCost(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pk' => ['required', 'integer'],
            'value' => ['required', 'numeric', 'min:0', 'max:9999999'],
        ]);

        $this->resolveItemList($request)->updateUnitCost((int) $validated['pk'], (float) $validated['value']);

        return response()->json(['success' => true]);
    }

    public function remove(Request $request): View
    {
        $validated = $request->validate(['item_id' => ['required', 'integer']]);
        $structureItemList = $this->resolveItemList($request);

        $structureItemList->remove((int) $validated['item_id']);

        return $this->renderItemRows($structureItemList);
    }

    /**
     * Prism warehouse items with stock left, for the item search box.
     * Also used by the Material Requisition Form pages.
     */
    public function searchPrismItems(Request $request): JsonResponse
    {
        $searchedDescription = (string) $request->input('search', '');

        $prismItems = DB::connection('prismWarehouseConnection')
            ->table('item')
            ->select('id', 'code', 'description')
            ->when(
                $searchedDescription === '',
                fn ($query) => $query->whereRaw('(total_quantity - quantity_on_queue) > 1'),
                fn ($query) => $query->whereRaw('(total_quantity - quantity_on_queue) >= 1')
                    ->where('description', 'like', '%'.$searchedDescription.'%')
            )
            ->orderByDesc('code')
            ->paginate(10, ['*'], 'page', $request->input('page'));

        return response()->json($prismItems);
    }

    private function resolveItemList(Request $request): StructureItemList
    {
        if ($request->filled('structure_id')) {
            abort_unless($request->user()->can('structure-edit'), 403);

            return StructureItemList::forStructure(Structure::findOrFail((int) $request->input('structure_id')));
        }

        abort_unless($request->user()->can('structure-create'), 403);

        return StructureItemList::forDraftOf($request->user()->id);
    }

    private function renderItemRows(StructureItemList $structureItemList): View
    {
        return view('power_house.warehousing.data_management.structure._item_rows', [
            'structure' => $structureItemList->structure(),
            'structureItems' => $structureItemList->items(),
        ]);
    }
}
