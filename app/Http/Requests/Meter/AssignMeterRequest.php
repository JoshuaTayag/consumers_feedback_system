<?php

namespace App\Http\Requests\Meter;

use App\Models\Meter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Meters page "Assign". control_no is the change meter request's control no., the kWh meter request's id,
 * or the new connection's control no., depending on control_type.
 */
class AssignMeterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $controlNumberRules = $this->input('control_type') === Meter::CONTROL_TYPE_KWH_METER_REQUEST
            ? ['required', 'integer', Rule::exists('kwh_meter_requests', 'id')->whereNull('deleted_at')]
            : ['required', 'string', 'max:255'];

        return [
            'control_type' => ['required', Rule::in(Meter::controlTypes())],
            'control_no' => $controlNumberRules,
            'account_number' => ['nullable', 'string', 'max:255'],
            'withdrawn_by' => ['required', 'integer', 'exists:users,id'],
            'seriv_number' => ['required', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'control_type' => 'transaction type',
            'control_no' => $this->input('control_type') === Meter::CONTROL_TYPE_KWH_METER_REQUEST ? 'kWh meter request' : 'control number',
            'withdrawn_by' => 'withdrawn by',
            'seriv_number' => 'SERIV number',
        ];
    }
}
