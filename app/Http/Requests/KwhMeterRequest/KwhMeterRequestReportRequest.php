<?php

namespace App\Http\Requests\KwhMeterRequest;

use Illuminate\Foundation\Http\FormRequest;

class KwhMeterRequestReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'requesitioner' => ['required', 'integer', 'exists:users,id'],
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
        ];
    }

    public function attributes(): array
    {
        return ['requesitioner' => 'requisitioner'];
    }
}
