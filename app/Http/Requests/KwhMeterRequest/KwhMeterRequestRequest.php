<?php

namespace App\Http\Requests\KwhMeterRequest;

use App\Models\KwhMeterRequest;
use App\Services\Meter\MeterAvailabilityService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Create and edit of a KWH meter request (edit only happens while it waits for approval). */
class KwhMeterRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'purpose' => ['required', 'string', 'max:500'],
            'meter_code_id' => ['required', 'integer', Rule::exists('meter_types', 'id')->whereNull('deleted_at')],
            'quantity' => ['required', 'integer', 'min:1'],
            'approved_by' => ['required', 'integer', 'exists:users,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'user_id' => 'requested by',
            'meter_code_id' => 'meter type',
            'approved_by' => 'approver',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->checkTsdLimits($validator);
            $this->checkMeterAvailability($validator);
        });
    }

    private function editedKwhMeterRequest(): ?KwhMeterRequest
    {
        $kwhMeterRequest = $this->route('kwh_meter_request');

        return $kwhMeterRequest instanceof KwhMeterRequest ? $kwhMeterRequest : null;
    }

    /** Users with the TSD role have a limit on open requests and on meters per request. */
    private function checkTsdLimits(Validator $validator): void
    {
        if (! $this->user()->hasRole('TSD')) {
            return;
        }

        $maxOpenRequests = (int) config('kwh_meter_request.tsd_limits.max_open_requests');
        $maxMetersPerRequest = (int) config('kwh_meter_request.tsd_limits.max_meters_per_request');

        $openRequestCount = KwhMeterRequest::openFor((int) $this->input('user_id'), $this->editedKwhMeterRequest()?->id)->count();

        if ($openRequestCount >= $maxOpenRequests) {
            $validator->errors()->add('user_id', "This requester already has {$openRequestCount} unliquidated requests (limit {$maxOpenRequests}). Please liquidate them before submitting a new one.");
        }

        if ((int) $this->input('quantity') > $maxMetersPerRequest) {
            $validator->errors()->add('quantity', "TSD can only request a maximum of {$maxMetersPerRequest} meters per request.");
        }
    }

    /** Same availability the form shows next to each meter type. */
    private function checkMeterAvailability(Validator $validator): void
    {
        $meterType = app(MeterAvailabilityService::class)
            ->meterTypesWithAvailability($this->editedKwhMeterRequest()?->id)
            ->firstWhere('id', (int) $this->input('meter_code_id'));

        $availableCount = max(0, (int) ($meterType?->available_count ?? 0));

        if ((int) $this->input('quantity') > $availableCount) {
            $validator->errors()->add('quantity', "Only {$availableCount} meter(s) of this type are available.");
        }
    }
}
