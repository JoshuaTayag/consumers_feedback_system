<?php

namespace App\Http\Requests\Meter;

use App\Models\Meter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Add or edit a meter. Serial and seal numbers must be unique among meters that are not deleted. */
class MeterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'meter_type_id' => ['required', 'integer', Rule::exists('meter_types', 'id')->whereNull('deleted_at')],
            'serial_number' => ['required', 'string', 'max:255', $this->uniqueAmongMeters('serial_number')],
            'erc_seal_number' => ['required', 'string', 'max:255', $this->uniqueAmongMeters('erc_seal_number')],
            'leyeco_seal_number' => ['required', 'string', 'max:255', $this->uniqueAmongMeters('leyeco_seal_number')],
        ];
    }

    public function attributes(): array
    {
        return [
            'meter_type_id' => 'meter type',
            'erc_seal_number' => 'ERC seal number',
            'leyeco_seal_number' => 'LEYECO V seal number',
        ];
    }

    private function uniqueAmongMeters(string $column)
    {
        $editedMeter = $this->route('meter');

        return Rule::unique('meters', $column)
            ->whereNull('deleted_at')
            ->ignore($editedMeter instanceof Meter ? $editedMeter->id : null);
    }
}
