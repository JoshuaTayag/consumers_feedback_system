<?php

namespace App\Http\Requests\Meter;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Mass Assignment: one scanned serial number for the selected kWh meter request. */
class MassAssignMeterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kwh_meter_request_id' => ['required', 'integer', Rule::exists('kwh_meter_requests', 'id')->whereNull('deleted_at')],
            'serial_number' => ['required', 'string', 'max:255'],
            'withdrawn_by' => ['required', 'integer', 'exists:users,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'kwh_meter_request_id' => 'kWh meter request',
            'withdrawn_by' => 'withdrawn by',
        ];
    }
}
