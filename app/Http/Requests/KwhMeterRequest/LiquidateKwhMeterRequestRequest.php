<?php

namespace App\Http\Requests\KwhMeterRequest;

use Illuminate\Foundation\Http\FormRequest;

class LiquidateKwhMeterRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'checked_by' => ['required', 'integer', 'exists:users,id'],
            'audited_by' => ['required', 'integer', 'exists:users,id'],
            'approved_by_liquidation' => ['required', 'integer', 'exists:users,id'],
            'liquidation_remarks' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'checked_by' => 'checked by (warehouse)',
            'audited_by' => 'audited by (IAD)',
            'approved_by_liquidation' => 'approved by (manager)',
        ];
    }
}
