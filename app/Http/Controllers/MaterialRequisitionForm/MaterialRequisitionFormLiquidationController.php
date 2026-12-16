<?php

namespace App\Http\Controllers\MaterialRequisitionForm;

use App\Exceptions\Pending\PendingActionRefused;
use App\Http\Controllers\Controller;
use App\Http\Requests\MaterialRequisitionForm\LiquidateMaterialRequisitionFormRequest;
use App\Models\MaterialRequisitionForm;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormService;
use App\Services\MaterialRequisitionForm\PrismWarehouseDocumentLookup;

class MaterialRequisitionFormLiquidationController extends Controller
{
    public function __construct(private readonly PrismWarehouseDocumentLookup $prismWarehouseDocumentLookup)
    {
    }

    /** The requester's liquidation page. */
    public function create(MaterialRequisitionForm $materialRequisitionForm)
    {
        $this->authorize('liquidate', $materialRequisitionForm);

        $materialRequisitionForm->load(['items.item', 'references', 'district', 'municipality', 'barangay', 'requester.employee', 'approver.employee']);

        return view('material_requisition_form.liquidate', [
            'materialRequisitionForm' => $materialRequisitionForm,
            'mcrtNumbers' => $this->prismWarehouseDocumentLookup->freeMcrtNumbers(),
            'mstNumbers' => $this->prismWarehouseDocumentLookup->freeMstNumbers(),
        ]);
    }

    public function store(LiquidateMaterialRequisitionFormRequest $request, MaterialRequisitionForm $materialRequisitionForm, MaterialRequisitionFormService $materialRequisitionFormService)
    {
        try {
            $materialRequisitionFormService->liquidate(
                $materialRequisitionForm,
                $request->user(),
                $request->liquidationAttributes(),
                $request->usedQuantitiesByItemId(),
                $request->uploadedImages(),
            );
        } catch (PendingActionRefused $refusal) {
            return redirect()->back()->withInput()->withError($refusal->getMessage());
        }

        return redirect()->route('material-requisition-form.index')->withSuccess('Record Successfully Liquidated!');
    }

    /** The liquidation as the approvers see it: used quantities, MCRT/MST details and photos. */
    public function show(MaterialRequisitionForm $materialRequisitionForm)
    {
        $this->authorize('view', $materialRequisitionForm);

        $materialRequisitionForm->load(['items.item', 'references', 'images', 'district', 'municipality', 'barangay', 'requester.employee', 'approver', 'confirmer', 'auditor']);

        return view('material_requisition_form.liquidation_show', [
            'materialRequisitionForm' => $materialRequisitionForm,
            'mcrt' => $this->prismWarehouseDocumentLookup->mcrt($materialRequisitionForm->mcrt_no),
            'mst' => $this->prismWarehouseDocumentLookup->mst($materialRequisitionForm->mst_no),
        ]);
    }
}
