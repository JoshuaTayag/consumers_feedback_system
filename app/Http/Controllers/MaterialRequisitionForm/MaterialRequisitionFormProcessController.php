<?php

namespace App\Http\Controllers\MaterialRequisitionForm;

use App\Exceptions\Pending\PendingActionRefused;
use App\Http\Controllers\Controller;
use App\Http\Requests\MaterialRequisitionForm\ProcessMaterialRequisitionFormRequest;
use App\Models\MaterialRequisitionForm;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormPendingService;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormProcessingService;
use Illuminate\Http\JsonResponse;

/** CETD processing, submitted from the form in the Pending details popup. */
class MaterialRequisitionFormProcessController extends Controller
{
    public function update(ProcessMaterialRequisitionFormRequest $request, MaterialRequisitionForm $materialRequisitionForm, MaterialRequisitionFormProcessingService $processingService): JsonResponse
    {
        try {
            if ($request->waitingStep() === MaterialRequisitionFormPendingService::PROCESSING_STEP_REQUEST_TYPE) {
                $processingService->assignRequestType($materialRequisitionForm, $request->user(), (int) $request->validated('req_type'), $request->validated('wo_no'), $request->validated('cetd_remarks'));

                return response()->json(['success' => true, 'finished' => true, 'message' => 'Request type saved. The MRF was sent to CETD for MRV/SERIV.']);
            }

            if ($request->waitingStep() === null) {
                throw new PendingActionRefused('This MRF is not waiting for processing.', 409);
            }

            $isFinished = $processingService->assignReferences(
                $materialRequisitionForm,
                $request->user(),
                $request->validated('wo_no'),
                array_values($request->validated('mrvs') ?? []),
                array_values($request->validated('serivs') ?? []),
                $request->validated('cetd_remarks'),
            );
        } catch (PendingActionRefused $refusal) {
            return response()->json(['success' => false, 'message' => $refusal->getMessage()], $refusal->httpStatus);
        }

        return response()->json([
            'success' => true,
            'finished' => $isFinished,
            'message' => $isFinished
                ? 'MRV/SERIV saved. The MRF is now For Liquidation.'
                : 'Saved. The MRF stays on your Pending list until an MRV or SERIV is assigned.',
        ]);
    }
}
