<?php

namespace App\Http\Requests\Membership;

use App\Models\Premembership;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Pre-membership Seminar (PMS) attendee form. */
class PreMembershipRequest extends FormRequest
{
    public const KIND_SINGLE = 'single';

    public const KIND_JOINT = 'joint';

    public const KIND_JURIDICAL = 'juridical';

    public const KIND_LABELS = [
        self::KIND_SINGLE => 'Single',
        self::KIND_JOINT => 'Joint',
        self::KIND_JURIDICAL => 'Juridical',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Premembership|null $preMember */
        $preMember = $this->route('preMembership');

        return [
            'first_name' => ['required', 'string', 'max:255', $this->notAlreadyRegistered($preMember)],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'membership_kind' => ['required', Rule::in(array_keys(self::KIND_LABELS))],
            'spouse' => ['nullable', 'required_if:membership_kind,'.self::KIND_JOINT, 'string', 'max:255'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'contact_no' => ['nullable', 'regex:/^09\d{9}$/'],
            'district' => ['required', 'integer', Rule::exists('districts', 'id')],
            'municipality' => ['required', 'integer', Rule::exists('municipalities', 'id')->where('district_id', $this->input('district'))->whereNull('deleted_at')],
            'barangay' => ['nullable', 'integer', Rule::exists('barangays', 'id')->where('municipality_id', $this->input('municipality'))->whereNull('deleted_at')],
            'sitio' => ['nullable', 'string', 'max:255'],
            'place_conducted' => ['required', Rule::in($this->allowedValues(config('membership.pms_places'), $preMember?->place_conducted))],
            'date_conducted' => ['required', 'date'],
            'time_conducted' => ['required', Rule::in($this->allowedValues(array_keys(config('membership.pms_times')), $preMember?->date_and_time_conducted?->format('H:i')))],
            'pms_conductor' => ['required', Rule::in($this->allowedValues(config('membership.pms_conductors'), $preMember?->pms_conductor))],
        ];
    }

    public function attributes(): array
    {
        return [
            'membership_kind' => 'membership',
            'contact_no' => 'contact no.',
            'pms_conductor' => 'PMS conductor',
        ];
    }

    public function messages(): array
    {
        return [
            'contact_no.regex' => 'The contact no. must be an 11-digit mobile number starting with 09.',
            'spouse.required_if' => 'The spouse is required for a joint membership.',
        ];
    }

    /** Column values for the pre_membership table. */
    public function preMemberAttributes(): array
    {
        $membershipKind = $this->validated('membership_kind');

        return [
            'first_name' => $this->validated('first_name'),
            'middle_name' => $this->validated('middle_name'),
            'last_name' => $this->validated('last_name'),
            'spouse' => $membershipKind === self::KIND_JOINT ? $this->validated('spouse') : null,
            'joint' => $membershipKind === self::KIND_JOINT,
            'single' => $membershipKind !== self::KIND_JOINT,
            'juridical' => $membershipKind === self::KIND_JURIDICAL,
            'date_of_birth' => $this->validated('date_of_birth'),
            'contact_no' => $this->validated('contact_no'),
            'district_id' => $this->validated('district'),
            'municipality_id' => $this->validated('municipality'),
            'barangay_id' => $this->validated('barangay'),
            'sitio' => $this->validated('sitio'),
            'date_and_time_conducted' => $this->validated('date_conducted').' '.$this->validated('time_conducted').':00',
            'pms_conductor' => trim($this->validated('pms_conductor')),
            'place_conducted' => trim($this->validated('place_conducted')),
        ];
    }

    /** The same person (first name, last name and date of birth) may only be registered once. */
    private function notAlreadyRegistered(?Premembership $preMember): Closure
    {
        return function (string $attribute, mixed $firstName, Closure $fail) use ($preMember) {
            if (! $this->filled('last_name') || ! strtotime((string) $this->input('date_of_birth'))) {
                return;
            }

            $isAlreadyRegistered = Premembership::query()
                ->where('first_name', trim((string) $firstName))
                ->where('last_name', trim((string) $this->input('last_name')))
                ->whereDate('date_of_birth', date('Y-m-d', strtotime((string) $this->input('date_of_birth'))))
                ->when($preMember, fn ($query) => $query->whereKeyNot($preMember->getKey()))
                ->exists();

            if ($isAlreadyRegistered) {
                $fail('This person (same name and date of birth) already attended a pre-membership seminar.');
            }
        };
    }

    /** The listed options (trimmed), plus the value already saved on the record being edited. */
    private function allowedValues(array $options, ?string $savedValue): array
    {
        return array_values(array_filter(array_unique([...array_map('trim', $options), trim((string) $savedValue)])));
    }
}
