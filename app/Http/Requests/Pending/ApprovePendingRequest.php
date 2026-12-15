<?php

namespace App\Http\Requests\Pending;

use Illuminate\Foundation\Http\FormRequest;

class ApprovePendingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pending_id' => ['required', 'integer'],
        ];
    }
}
