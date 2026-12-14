<?php

namespace App\Http\Requests\ChangeMeter;

use Illuminate\Foundation\Http\FormRequest;

class AssignMeterToChangeMeterRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cm_id' => ['required', 'integer', 'exists:change_meter_requests,id'],
            'new_meter_serial_no' => ['required', 'integer', 'exists:meters,id'],
        ];
    }
}
