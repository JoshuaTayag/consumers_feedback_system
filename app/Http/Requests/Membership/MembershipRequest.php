<?php

namespace App\Http\Requests\Membership;

use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\District;
use App\Models\DataManagement\Municipality;
use App\Models\Membership;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Member form. Text limits follow the legacy table's column sizes, and the address is
 * picked by id but saved as names, the way the old membership system stores it.
 */
class MembershipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $member = $this->route('membership');
        $sizes = Membership::COLUMN_SIZES;

        return [
            'or_no' => ['required', 'string', 'max:'.$sizes['OR No'], Rule::unique('sqlSrvMembership.Consumer Masterdatabase Table', 'OR No')->ignore($member?->id)],
            'or_no_issued' => ['required', 'date', 'before_or_equal:today'],
            'first_name' => ['required', 'string', 'max:'.$sizes['First Name']],
            'middle_name' => ['nullable', 'string', 'max:'.$sizes['Middle Name']],
            'last_name' => ['required', 'string', 'max:'.$sizes['Last Name']],
            'joint' => ['boolean'],
            'spouse' => ['nullable', 'required_if:joint,1', 'string', 'max:'.$sizes['Joint Name']],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'contact_no' => ['required', 'regex:/^09\d{9}$/'],
            'district' => ['required', 'integer', Rule::exists('districts', 'id')],
            'municipality' => ['required', 'integer', Rule::exists('municipalities', 'id')->where('district_id', $this->input('district'))],
            'barangay' => ['nullable', 'integer', Rule::exists('barangays', 'id')->where('municipality_id', $this->input('municipality'))],
            'sitio' => ['nullable', 'string', 'max:'.$sizes['Sitio']],
            'membership_status' => ['nullable', 'max:'.$sizes['Status'], Rule::in($this->allowedValues(Membership::statusOptions(), $member?->text('Status')))],
            'membership_type' => ['nullable', 'max:'.$sizes['MemType'], Rule::in($this->allowedValues(Membership::typeOptions(), $member?->text('MemType')))],
            'remarks' => ['nullable', 'string', 'max:'.$sizes['Remarks']],
        ];
    }

    public function attributes(): array
    {
        return [
            'or_no' => 'OR no.',
            'or_no_issued' => 'OR date issued',
            'spouse' => 'joint name',
            'contact_no' => 'contact no.',
        ];
    }

    public function messages(): array
    {
        return [
            'contact_no.regex' => 'The contact no. must be an 11-digit mobile number starting with 09.',
            'spouse.required_if' => 'The joint name is required for a joint membership.',
        ];
    }

    /** Column values for the legacy table. */
    public function memberAttributes(): array
    {
        $isJoint = $this->boolean('joint');

        return [
            'OR No' => trim($this->validated('or_no')),
            'OR No Issued' => $this->validated('or_no_issued'),
            'First Name' => $this->validated('first_name'),
            'Middle Name' => $this->validated('middle_name'),
            'Last Name' => $this->validated('last_name'),
            'Joint' => $isJoint,
            'Joint Name' => $isJoint ? $this->validated('spouse') : null,
            'DateBirth' => $this->validated('date_of_birth'),
            'Celphone' => $this->validated('contact_no'),
            'District' => District::find($this->validated('district'))?->district_name,
            'Municipality' => Municipality::find($this->validated('municipality'))?->municipality_name,
            'Brgy' => $this->validated('barangay') ? Barangay::find($this->validated('barangay'))?->barangay_name : null,
            'Sitio' => $this->validated('sitio'),
            'Status' => $this->validated('membership_status'),
            'MemType' => $this->validated('membership_type'),
            'Remarks' => $this->validated('remarks'),
        ];
    }

    /** The listed options, plus the value already saved on the record being edited. */
    private function allowedValues(array $options, ?string $savedValue): array
    {
        return array_values(array_filter(array_unique([...$options, (string) $savedValue])));
    }
}
