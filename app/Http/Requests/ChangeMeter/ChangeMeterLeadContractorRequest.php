<?php

namespace App\Http\Requests\ChangeMeter;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creating and updating a change meter contractor team lead.
 */
class ChangeMeterLeadContractorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'contractor_team_leader_full_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('change_meter_lead_contractors', 'contractor_team_leader_full_name')
                    ->ignore($this->route('change_meter_lead_contractor'))
                    ->whereNull('deleted_at'),
            ],
            'area' => ['required', 'string', 'max:255'],
            'municipality' => ['required', 'string', 'max:255'],
            'signature' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ];
    }
}
