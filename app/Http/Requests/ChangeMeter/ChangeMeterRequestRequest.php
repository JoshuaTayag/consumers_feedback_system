<?php

namespace App\Http\Requests\ChangeMeter;

use App\Models\ChangeMeterRequest;
use App\Models\ChangeMeterRequestFees;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the change meter request create (POST) and edit (PUT) forms.
 * Input names stay as the forms send them; changeMeterRequestAttributes() maps them to columns.
 */
class ChangeMeterRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isCreating = $this->isMethod('post');
        $meterNumberRule = Rule::unique('sqlSrvHousewiring.Service Connect Table', 'MeterNo');

        if (! $isCreating && $this->changeMeterRequestBeingEdited()) {
            $meterNumberRule->ignore($this->changeMeterRequestBeingEdited()->control_no, 'SCONo');
        }

        $rules = [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'contact_no' => ['nullable', 'regex:/^((09))[0-9]{9}/', 'digits:11'],
            'email' => ['nullable', 'email', 'max:255'],
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')->whereNull('deleted_at')],
            'feeder_id' => ['required', 'integer', Rule::exists('feeders', 'id')->where('area_id', $this->input('area_id'))->whereNull('deleted_at')],
            'municipality' => ['required', 'integer', Rule::exists('municipalities', 'id')->whereNull('deleted_at')],
            'barangay' => ['required', 'integer', Rule::exists('barangays', 'id')->where('municipality_id', $this->input('municipality'))->whereNull('deleted_at')],
            'sitio' => ['nullable', 'string', 'max:255'],
            'care_of' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'membership_or' => ['nullable', 'string', 'max:255'],
            'consumer_type' => [$isCreating ? 'nullable' : 'required', 'string', 'max:255'],
            'old_meter' => ['required', 'string', 'max:255'],
            'meter_or_no' => ['nullable', 'string', 'max:255'],
            'meter_no' => ['nullable', 'string', 'max:255', $meterNumberRule],
            'last_reading' => ['nullable', 'numeric'],
            'reading_initial' => ['nullable', 'numeric'],
            'remarks' => ['nullable', 'string'],
            'process_date' => ['required', 'date'],
            'kwh_meter_request_control_no' => ['nullable', 'integer', Rule::exists('kwh_meter_requests', 'id')],
        ];

        if ($isCreating) {
            $rules['electric_service_detail'] = ['required', 'string', 'max:255'];
            $rules['request_slip_id'] = ['nullable', 'integer'];
        }

        foreach (ChangeMeterRequestFees::FEE_TYPES as $feeType) {
            $rules[$feeType] = ['nullable', 'numeric', 'min:0'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'feeder_id.exists' => 'The selected feeder does not belong to the selected area.',
            'barangay.exists' => 'The selected barangay does not belong to the selected municipality.',
            'old_meter.required' => 'The old meter no. is required.',
        ];
    }

    /**
     * change_meter_requests columns from the form. The kWh meter request decides the type of meter.
     */
    public function changeMeterRequestAttributes(): array
    {
        $validated = $this->validated();
        $kwhMeterRequest = isset($validated['kwh_meter_request_control_no'])
            ? \App\Models\KwhMeterRequest::find($validated['kwh_meter_request_control_no'])
            : null;

        $attributes = [
            'first_name' => $validated['first_name'],
            'middle_name' => null,
            'last_name' => $validated['last_name'],
            'contact_no' => $validated['contact_no'] ?? null,
            'email' => $validated['email'] ?? null,
            'area_id' => $validated['area_id'],
            'feeder_id' => $validated['feeder_id'],
            'municipality_id' => $validated['municipality'],
            'barangay_id' => $validated['barangay'],
            'sitio' => $validated['sitio'] ?? null,
            'care_of' => $validated['care_of'] ?? null,
            'location' => $validated['location'] ?? null,
            'membership_or' => $validated['membership_or'] ?? null,
            'old_meter_no' => $validated['old_meter'],
            'meter_or_number' => $validated['meter_or_no'] ?? null,
            'meter_or_date' => null,
            'type_of_meter' => $kwhMeterRequest?->meter_code_id,
            'last_reading' => $validated['last_reading'] ?? null,
            'initial_reading' => $validated['reading_initial'] ?? null,
            'remarks' => $validated['remarks'] ?? null,
            'kwh_meter_request_id' => $validated['kwh_meter_request_control_no'] ?? null,
        ];

        if ($this->isMethod('post')) {
            return $attributes + [
                'account_number' => $validated['electric_service_detail'],
                // Editing never changed the process date of the request (only of its Housewiring record)
                'process_date' => $validated['process_date'],
                'consumer_type' => ($validated['consumer_type'] ?? null) ?: 'N/A',
                'created_by' => $this->user()->id,
            ];
        }

        return $attributes + ['consumer_type' => $validated['consumer_type']];
    }

    /**
     * Fee name => amount for the fee inputs that were sent (a fee not sent is left unchanged).
     */
    public function feeAmounts(): array
    {
        return array_intersect_key($this->validated(), array_flip(ChangeMeterRequestFees::FEE_TYPES));
    }

    /**
     * Values for the legacy Housewiring record that are not stored on the change meter request.
     */
    public function housewiringDetails(): array
    {
        return [
            'consumer_type' => $this->validated('consumer_type'),
            'meter_no' => $this->validated('meter_no'),
            'process_date' => $this->validated('process_date'),
            'log_name' => $this->user()->name,
        ];
    }

    private function changeMeterRequestBeingEdited(): ?ChangeMeterRequest
    {
        return ChangeMeterRequest::find($this->route('id'));
    }
}
