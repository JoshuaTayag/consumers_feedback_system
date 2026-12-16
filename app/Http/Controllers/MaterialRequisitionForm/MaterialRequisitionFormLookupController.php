<?php

namespace App\Http\Controllers\MaterialRequisitionForm;

use App\Http\Controllers\Controller;
use App\Services\MaterialRequisitionForm\PrismWarehouseDocumentLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Prism warehouse documents for the MRF pages (AJAX). */
class MaterialRequisitionFormLookupController extends Controller
{
    public function __construct(private readonly PrismWarehouseDocumentLookup $prismWarehouseDocumentLookup)
    {
        $this->middleware('permission:material-requisition-form-process', ['only' => ['mrvNumbers', 'serivNumbers']]);
        $this->middleware('permission:material-requisition-form-create', ['only' => ['mcrt', 'mst']]);
    }

    /** Free MRV numbers for the processing form's search box. */
    public function mrvNumbers(Request $request): JsonResponse
    {
        return response()->json($this->prismWarehouseDocumentLookup->searchFreeMrvNumbers($request->input('search'), (int) $request->input('page', 1)));
    }

    /** Free SERIV numbers for the processing form's search box. */
    public function serivNumbers(Request $request): JsonResponse
    {
        return response()->json($this->prismWarehouseDocumentLookup->searchFreeSerivNumbers($request->input('search'), (int) $request->input('page', 1)));
    }

    /** Header and items of an MCRT, shown when the requester picks it on the liquidation page. */
    public function mcrt(string $mcrtNumber): JsonResponse
    {
        $mcrt = $this->prismWarehouseDocumentLookup->mcrt($mcrtNumber);

        return $mcrt ? response()->json($mcrt) : response()->json(['message' => 'MCRT not found.'], 404);
    }

    /** Header and items of an MST, shown when the requester picks it on the liquidation page. */
    public function mst(string $mstNumber): JsonResponse
    {
        $mst = $this->prismWarehouseDocumentLookup->mst($mstNumber);

        return $mst ? response()->json($mst) : response()->json(['message' => 'MST not found.'], 404);
    }
}
