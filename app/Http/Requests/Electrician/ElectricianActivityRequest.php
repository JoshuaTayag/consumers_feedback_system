<?php

namespace App\Http\Requests\Electrician;

use App\Models\BarangayElectrician\ElectricianActivity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ElectricianActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name_of_activity' => ['required', 'string', 'max:255'],
            'conducted_by' => ['required', 'string', 'max:255'],
            'date_of_activity_start' => ['required', 'date'],
            'date_of_activity_end' => ['required', 'date', 'after_or_equal:date_of_activity_start'],
            'time_conducted_start' => ['required', 'date_format:H:i'],
            'time_conducted_end' => ['required', 'date_format:H:i'],
            'venue' => ['required', 'string', 'max:255'],
            'participants' => ['required', 'integer', function (string $attribute, mixed $value, \Closure $fail) {
                if ((int) $value !== ElectricianActivity::ALL_DISTRICTS && ! \App\Models\DataManagement\District::whereKey($value)->exists()) {
                    $fail('Please choose the target participants.');
                }
            }],
            'attendees' => ['required', 'array', 'min:1'],
            'attendees.*' => ['integer', 'distinct', Rule::exists('barangay_electricians', 'id')->whereNull('deleted_at')],
        ];
    }

    public function messages(): array
    {
        return [
            'date_of_activity_end.after_or_equal' => 'The end date cannot be before the start date.',
            'attendees.required' => 'Please add at least one attendee.',
            'attendees.*.exists' => 'One of the attendees is not a registered electrician.',
        ];
    }
}
