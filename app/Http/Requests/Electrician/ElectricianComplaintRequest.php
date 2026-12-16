<?php

namespace App\Http\Requests\Electrician;

use App\Models\BarangayElectrician\ElectricianComplaint;
use App\Models\Electrician;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ElectricianComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $natureIds = collect(config('constants.nature_of_complaint_barangay_electrician'))->pluck('id')->map(fn ($id) => (string) $id);

        return [
            'complainant' => ['required', 'string', 'max:255'],
            'contact_no' => ['nullable', 'regex:/^09\d{9}$/'],
            'district' => ['required', 'integer', Rule::exists('districts', 'id')],
            'municipality' => ['required', 'integer', Rule::exists('municipalities', 'id')->where('district_id', $this->input('district'))],
            'barangay' => ['required', 'integer', Rule::exists('barangays', 'id')->where('municipality_id', $this->input('municipality'))],

            // An approved electrician, or the one already on the complaint being edited.
            'electrician' => ['required', 'integer', Rule::exists('barangay_electricians', 'id')
                ->whereNull('deleted_at')
                ->where(function ($query) {
                    $query->where('application_status', Electrician::STATUS_APPROVED)
                        ->orWhere('id', $this->route('electricianComplaint')?->electrician_id);
                })],
            'nature_of_complaint' => ['required', Rule::in($natureIds->push(ElectricianComplaint::OTHER_NATURE))],
            'other_complaint' => ['nullable', 'required_if:nature_of_complaint,'.ElectricianComplaint::OTHER_NATURE, 'string', 'max:255'],
            'complaint_date' => ['required', 'date', 'before_or_equal:today'],
            'act_of_misconduct' => ['required', Rule::in(collect(config('constants.act_of_misconduct'))->pluck('id'))],

            'sanction_type' => ['required', Rule::in(array_keys(ElectricianComplaint::SANCTION_LABELS))],
            'suspension_from' => ['nullable', 'required_if:sanction_type,'.ElectricianComplaint::SANCTION_SUSPENSION, 'date'],
            'suspension_to' => ['nullable', 'required_if:sanction_type,'.ElectricianComplaint::SANCTION_SUSPENSION, 'date', 'after_or_equal:suspension_from'],
            'revocation_date' => ['nullable', 'required_if:sanction_type,'.ElectricianComplaint::SANCTION_REVOCATION, 'date'],
            'sanction_remarks' => ['nullable', 'string', 'max:255'],

            'status_of_complaint' => ['required', Rule::in(array_keys(ElectricianComplaint::STATUS_LABELS))],
            'status_explanation' => ['nullable', 'required_if:status_of_complaint,'.ElectricianComplaint::STATUS_UNRESOLVED, 'string', 'max:255'],

            'attached_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'electrician.exists' => 'Please choose an approved electrician.',
            'other_complaint.required_if' => 'Please describe the complaint when the nature is "Others".',
            'suspension_from.required_if' => 'The suspension start date is required for a Suspension.',
            'suspension_to.required_if' => 'The suspension end date is required for a Suspension.',
            'revocation_date.required_if' => 'The revocation date is required for a Revocation of Accreditation.',
            'status_explanation.required_if' => 'Please explain why the complaint is un-resolved.',
            'contact_no.regex' => 'The contact no. must be an 11-digit mobile number starting with 09.',
            'attached_file.mimes' => 'The attachment must be a PDF file.',
            'attached_file.max' => 'The attachment may not be larger than 10 MB.',
        ];
    }
}
