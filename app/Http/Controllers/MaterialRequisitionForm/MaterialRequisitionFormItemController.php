<?php

namespace App\Http\Controllers\MaterialRequisitionForm;

use App\Http\Controllers\Controller;
use App\Models\DataManagement\StockedItem;
use App\Models\DataManagement\Structure;
use App\Models\MaterialRequisitionForm;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormItemList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Inline editing of an MRF's item list (AJAX). With an mrf_id the request changes that MRF
 * (only its requester, only while it waits for approval); without one it changes the user's
 * own draft for a new MRF.
 */
class MaterialRequisitionFormItemController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:material-requisition-form-create|material-requisition-form-edit');
    }

    public function addStructure(Request $request): View
    {
        $validated = $request->validate(['structure_id' => ['required', 'integer']]);

        $itemList = $this->resolveItemList($request);
        $itemList->addStructure(Structure::findOrFail($validated['structure_id']));

        return $this->renderItemRows($itemList);
    }

    public function addItem(Request $request): View
    {
        $validated = $request->validate(['item_id' => ['required', 'string']]);

        $itemList = $this->resolveItemList($request);
        $itemList->add(StockedItem::findOrFail($validated['item_id']));

        return $this->renderItemRows($itemList);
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

    public function remove(Request $request): View
    {
        $validated = $request->validate(['item_id' => ['required', 'integer']]);

        $itemList = $this->resolveItemList($request);
        $itemList->remove((int) $validated['item_id']);

        return $this->renderItemRows($itemList);
    }

    private function resolveItemList(Request $request): MaterialRequisitionFormItemList
    {
        if ($request->filled('mrf_id')) {
            $materialRequisitionForm = MaterialRequisitionForm::findOrFail((int) $request->input('mrf_id'));
            $this->authorize('update', $materialRequisitionForm);

            return MaterialRequisitionFormItemList::forForm($materialRequisitionForm);
        }

        abort_unless($request->user()->can('material-requisition-form-create'), 403);

        return MaterialRequisitionFormItemList::forDraftOf($request->user()->id);
    }

    private function renderItemRows(MaterialRequisitionFormItemList $itemList): View
    {
        return view('material_requisition_form._item_rows', [
            'requisitionItems' => $itemList->items(),
            'isEditable' => true,
        ]);
    }
}
