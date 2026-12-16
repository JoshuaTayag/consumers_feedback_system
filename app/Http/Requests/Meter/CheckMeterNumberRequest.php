<?php

namespace App\Http\Requests\Meter;

use Illuminate\Foundation\Http\FormRequest;

/** The live "already exists" checks on the add/edit meter popup and the assign popup. */
class CheckMeterNumberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'serial_number' => ['nullable', 'string', 'max:255'],
            'erc_seal_number' => ['nullable', 'string', 'max:255'],
            'leyeco_seal_number' => ['nullable', 'string', 'max:255'],
            'control_no' => ['nullable', 'string', 'max:255'],
            'meter_id' => ['nullable', 'integer'],
        ];
    }
}
