<?php

namespace App\Http\Requests\ChangeMeter;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates dispatching a request to a crew (crew_dispatched) and transferring it
 * to another crew (crew_dispatched_to). The crew must exist and be active.
 */
class DispatchChangeMeterRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $activeCrew = Rule::exists('change_meter_contractors', 'id')->where('status', 1)->whereNull('deleted_at');

        return [
            'cm_id' => ['required', 'integer', 'exists:change_meter_requests,id'],
            $this->crewField() => ['required', 'integer', $activeCrew],
        ];
    }

    public function messages(): array
    {
        return [
            $this->crewField().'.exists' => 'The selected crew does not exist or is inactive.',
        ];
    }

    public function crewId(): int
    {
        return (int) $this->validated($this->crewField());
    }

    private function crewField(): string
    {
        return $this->routeIs('cmTransferOfDispatching') ? 'crew_dispatched_to' : 'crew_dispatched';
    }
}
