<?php

namespace App\Http\Requests\ChangeMeter;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters of the change meter request PDF report.
 * app_status: 0 all, 1 unacted, 2 acted - completed, 3 acted - not completed, 4 dispatched.
 */
class ChangeMeterReportRequest extends FormRequest
{
    public const STATUS_ALL = 0;

    public const STATUS_UNACTED = 1;

    public const STATUS_ACTED_COMPLETED = 2;

    public const STATUS_ACTED_NOT_COMPLETED = 3;

    public const STATUS_DISPATCHED = 4;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'app_status' => ['nullable', Rule::in([self::STATUS_ALL, self::STATUS_UNACTED, self::STATUS_ACTED_COMPLETED, self::STATUS_ACTED_NOT_COMPLETED, self::STATUS_DISPATCHED])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'area' => ['nullable', 'integer'],
            'municipality' => ['nullable', 'integer'],
            'barangay' => ['nullable', 'integer'],
            'damage_cause' => ['nullable', 'integer'],
            'contractor_id' => ['nullable', 'integer'],
        ];
    }
}
