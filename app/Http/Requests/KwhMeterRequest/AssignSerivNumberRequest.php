<?php

namespace App\Http\Requests\KwhMeterRequest;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignSerivNumberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'seriv_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('kwh_meter_requests', 'seriv_number')->ignore($this->route('kwh_meter_request')),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['seriv_number' => 'SERIV number'];
    }
}
