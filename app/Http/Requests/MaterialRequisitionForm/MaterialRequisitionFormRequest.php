<?php

namespace App\Http\Requests\MaterialRequisitionForm;

use App\Models\Temporary\TempMaterialRequisitionFormItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Creating an MRF (store) or changing one still waiting for approval (update). */
class MaterialRequisitionFormRequest extends FormRequest
{
    public const MAX_IMAGES = 3;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isNewForm = $this->route('materialRequisitionForm') === null;

        return [
            'project_name' => ['required', 'string', 'max:255'],
            'approved_by' => ['required', 'integer', 'exists:users,id'],
            'area_id' => ['required', 'integer', Rule::in(collect(config('constants.area_id'))->pluck('id'))],
            'district' => ['required', 'integer', 'exists:districts,id'],
            'municipality' => ['required', 'integer', Rule::exists('municipalities', 'id')->where('district_id', $this->input('district'))],
            'barangay' => ['nullable', 'integer', Rule::exists('barangays', 'id')->where('municipality_id', $this->input('municipality'))],
            'sitio' => ['nullable', 'string', 'max:255'],
            'substation' => ['nullable', 'integer', Rule::in(collect(config('constants.substations'))->pluck('id'))],
            'feeder' => ['nullable', 'integer', Rule::in(collect(config('constants.feeders'))->pluck('id'))],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'image_path' => [$isNewForm ? 'required' : 'nullable', 'array', 'max:'.self::MAX_IMAGES],
            'image_path.*' => ['image', 'mimes:jpg,jpeg,png,gif', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return [
            'approved_by' => 'approver',
            'area_id' => 'area',
            'image_path' => 'images',
            'image_path.*' => 'image',
        ];
    }

    /** A new MRF needs at least one item in the requester's draft list. */
    public function withValidator(Validator $validator): void
    {
        if ($this->route('materialRequisitionForm') !== null) {
            return;
        }

        $validator->after(function (Validator $validator) {
            if (! TempMaterialRequisitionFormItem::where('user_id', $this->user()->id)->exists()) {
                $validator->errors()->add('items', 'Please add at least one item.');
            }
        });
    }

    /** The validated input as MRF columns. */
    public function formAttributes(): array
    {
        return [
            'project_name' => $this->validated('project_name'),
            'approved_id' => (int) $this->validated('approved_by'),
            'area_id' => (int) $this->validated('area_id'),
            'district_id' => (int) $this->validated('district'),
            'municipality_id' => (int) $this->validated('municipality'),
            'barangay_id' => $this->validated('barangay'),
            'sitio' => $this->validated('sitio'),
            'substation_id' => $this->validated('substation'),
            'feeder_id' => $this->validated('feeder'),
            'remarks' => $this->validated('remarks'),
        ];
    }

    /** @return \Illuminate\Http\UploadedFile[] */
    public function uploadedImages(): array
    {
        return $this->file('image_path') ?? [];
    }
}
