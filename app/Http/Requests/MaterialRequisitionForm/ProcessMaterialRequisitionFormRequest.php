<?php

namespace App\Http\Requests\MaterialRequisitionForm;

use App\Services\MaterialRequisitionForm\MaterialRequisitionFormPendingService;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormProcessingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** CETD processing from the Pending page: the request type (step 1), or WO/MRV/SERIV (step 2). */
class ProcessMaterialRequisitionFormRequest extends FormRequest
{
    /** Request type "Construction Work Order" needs a WO no. from the start. */
    public const REQUEST_TYPE_CONSTRUCTION_WORK_ORDER = 2;

    public function authorize(): bool
    {
        return $this->user()->can('material-requisition-form-process');
    }

    public function rules(): array
    {
        $remarksRules = ['cetd_remarks' => ['nullable', 'string', 'max:1000']];

        if ($this->waitingStep() === MaterialRequisitionFormPendingService::PROCESSING_STEP_REQUEST_TYPE) {
            return $remarksRules + [
                'req_type' => ['required', 'integer', Rule::in(collect(config('constants.mer_request_type'))->pluck('id'))],
                'wo_no' => ['nullable', 'required_if:req_type,'.self::REQUEST_TYPE_CONSTRUCTION_WORK_ORDER, 'string', 'max:50'],
            ];
        }

        return $remarksRules + [
            'wo_no' => ['nullable', 'string', 'max:50'],
            'mrvs' => ['nullable', 'array'],
            'mrvs.*' => ['string', 'max:50', 'distinct'],
            'serivs' => ['nullable', 'array'],
            'serivs.*' => ['string', 'max:50', 'distinct'],
        ];
    }

    public function attributes(): array
    {
        return [
            'req_type' => 'request type',
            'wo_no' => 'WO no.',
            'mrvs.*' => 'MRV no.',
            'serivs.*' => 'SERIV no.',
            'cetd_remarks' => 'remarks',
        ];
    }

    public function waitingStep(): ?int
    {
        return app(MaterialRequisitionFormProcessingService::class)->waitingStepOf($this->route('materialRequisitionForm'));
    }
}
