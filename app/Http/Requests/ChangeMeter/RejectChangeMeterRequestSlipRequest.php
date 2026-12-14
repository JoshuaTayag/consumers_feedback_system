<?php

namespace App\Http\Requests\ChangeMeter;

use Illuminate\Foundation\Http\FormRequest;

class RejectChangeMeterRequestSlipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'request_slip_id' => ['required', 'integer'],
            'rejection_reason' => ['required', 'string', 'max:255'],
        ];
    }
}
