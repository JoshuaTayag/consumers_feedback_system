<?php

namespace App\Http\Requests\Pending;

use Illuminate\Foundation\Http\FormRequest;

class DisapprovePendingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pending_id' => ['required', 'integer'],
            'remarks' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['remarks' => 'reason for disapproval'];
    }
}
