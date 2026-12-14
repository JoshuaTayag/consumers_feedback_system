<?php

namespace App\Http\Requests\ChangeMeter;

use Illuminate\Foundation\Http\FormRequest;

class ResetChangeMeterRequestStatusRequest extends FormRequest
{
    public const MINIMUM_REASON_WORDS = 10;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (str_word_count((string) $value) < self::MINIMUM_REASON_WORDS) {
                        $fail('The reason must contain at least '.self::MINIMUM_REASON_WORDS.' words.');
                    }
                },
            ],
        ];
    }
}
