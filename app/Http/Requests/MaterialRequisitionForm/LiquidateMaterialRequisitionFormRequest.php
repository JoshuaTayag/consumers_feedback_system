<?php

namespace App\Http\Requests\MaterialRequisitionForm;

use App\Models\MaterialRequisitionForm;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** The requester's liquidation of an MRF that is "For Liquidation". */
class LiquidateMaterialRequisitionFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('liquidate', $this->materialRequisitionForm());
    }

    public function rules(): array
    {
        $materialRequisitionFormId = $this->materialRequisitionForm()->id;

        return [
            'date_acted' => ['required', 'date'],
            'date_finished' => ['required', 'date', 'after_or_equal:date_acted'],
            'lineman' => ['required', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'mcrt_no' => ['nullable', 'string', 'max:50', Rule::unique('material_requisition_forms', 'mcrt_no')->ignore($materialRequisitionFormId)],
            'mst_no' => ['nullable', 'string', 'max:50', Rule::unique('material_requisition_forms', 'mst_no')->ignore($materialRequisitionFormId)],
            'used_quantity' => ['required', 'array'],
            'used_quantity.*' => ['required', 'integer', 'min:0'],
            'image_path' => ['required', 'array', 'max:'.MaterialRequisitionFormRequest::MAX_IMAGES],
            'image_path.*' => ['image', 'mimes:jpg,jpeg,png,gif', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return [
            'lineman' => 'lineman/s',
            'mcrt_no' => 'MCRT no.',
            'mst_no' => 'MST no.',
            'used_quantity.*' => 'used quantity',
            'image_path' => 'images',
            'image_path.*' => 'image',
        ];
    }

    public function messages(): array
    {
        return [
            'mcrt_no.unique' => 'This MCRT no. is already used on another MRF.',
            'mst_no.unique' => 'This MST no. is already used on another MRF.',
        ];
    }

    /** Every item of the MRF needs a used quantity, from 0 up to the requested quantity. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('used_quantity') || $validator->errors()->has('used_quantity.*')) {
                return;
            }

            $usedQuantities = $this->input('used_quantity', []);

            foreach ($this->materialRequisitionForm()->items()->with('item')->get() as $requisitionItem) {
                $itemLabel = $requisitionItem->item?->description ?? $requisitionItem->nea_code;

                if (! array_key_exists($requisitionItem->id, $usedQuantities)) {
                    $validator->errors()->add('used_quantity', "Please enter the used quantity of {$itemLabel}.");
                } elseif ((int) $usedQuantities[$requisitionItem->id] > (int) $requisitionItem->quantity) {
                    $validator->errors()->add("used_quantity.{$requisitionItem->id}", "The used quantity of {$itemLabel} cannot be more than the {$requisitionItem->quantity} requested.");
                }
            }
        });
    }

    public function liquidationAttributes(): array
    {
        return [
            'date_acted' => $this->validated('date_acted'),
            'date_finished' => $this->validated('date_finished'),
            'linemans' => $this->validated('lineman'),
            'liquidation_remarks' => $this->validated('remarks'),
            'mcrt_no' => $this->validated('mcrt_no'),
            'mst_no' => $this->validated('mst_no'),
        ];
    }

    /** @return array<int, int> used quantity keyed by MRF item id */
    public function usedQuantitiesByItemId(): array
    {
        return array_map('intval', $this->validated('used_quantity'));
    }

    /** @return \Illuminate\Http\UploadedFile[] */
    public function uploadedImages(): array
    {
        return $this->file('image_path') ?? [];
    }

    private function materialRequisitionForm(): MaterialRequisitionForm
    {
        return $this->route('materialRequisitionForm');
    }
}
