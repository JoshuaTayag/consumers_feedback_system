<?php

namespace App\Http\Requests\ChangeMeter;

use App\Models\ChangeMeterRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the web "Meter Posting" form.
 */
class PostChangeMeterRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cm_id' => ['required', 'integer', 'exists:change_meter_requests,id'],
            'status' => ['required', Rule::in([ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED, ChangeMeterRequest::STATUS_ACTED_COMPLETED])],
            'date_acted' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'meter_no' => ['nullable', 'required_if:status,'.ChangeMeterRequest::STATUS_ACTED_COMPLETED, 'string', 'max:255'],
            'seal_no' => ['nullable', 'string', 'max:255'],
            'erc_seal' => ['nullable', 'string', 'max:255'],
            'damage_cause' => ['nullable', 'integer', 'exists:kwh_meter_damage_cause_types,id'],
            'crew' => ['nullable', 'integer', 'exists:change_meter_contractors,id'],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
            'feeder_id' => ['nullable', 'integer', 'exists:feeders,id'],
            'care_of' => ['nullable', 'string', 'max:255'],
            'last_reading' => ['nullable', 'numeric'],
            'reading_initial' => ['nullable', 'numeric'],
            'crew_remarks' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'meter_no.required_if' => 'The meter no. is required when the request is ACTED - COMPLETED.',
        ];
    }

    /**
     * The posting details for ChangeMeterPostingService.
     */
    public function postingDetails(): array
    {
        return collect($this->validated())->except('cm_id')->all();
    }
}
