{{--
  Complaint fields, shared by the create and edit pages.
  Needs: $electricianComplaint (new or saved), $electricians, $districts, $municipalities, $barangays.
--}}
@php
  use App\Models\BarangayElectrician\ElectricianComplaint;

  $dateValue = fn (string $field, string $column) => old($field, $electricianComplaint->{$column}?->format('Y-m-d'));
  $selectedNature = (string) old('nature_of_complaint', $electricianComplaint->exists
      ? ($electricianComplaint->nature_of_complaint ?? ElectricianComplaint::OTHER_NATURE)
      : '');
  $sanctionType = (int) old('sanction_type', $electricianComplaint->sanction_type);
  $complaintStatus = (int) old('status_of_complaint', $electricianComplaint->status_of_complaint);
@endphp

@if ($errors->any())
  <div class="alert alert-danger">
    <strong>Please check the form.</strong>
    <ul class="mb-0 mt-1">
      @foreach ($errors->all() as $errorMessage)
        <li>{{ $errorMessage }}</li>
      @endforeach
    </ul>
  </div>
@endif

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-user me-2"></i>Complainant</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-md-8">
        <label for="complainant" class="form-label ui-label">Complainant Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="complainant" name="complainant" maxlength="255" value="{{ old('complainant', $electricianComplaint->complainant_name) }}" required>
      </div>
      <div class="col-12 col-md-4">
        <label for="contact_no" class="form-label ui-label">Contact No.</label>
        <input type="text" class="form-control" id="contact_no" name="contact_no" inputmode="numeric" pattern="09[0-9]{9}" maxlength="11" placeholder="09XXXXXXXXX" value="{{ old('contact_no', $electricianComplaint->complainant_contact_no) }}">
      </div>
      @include('partials.address-fields', [
        'selectedDistrictId' => old('district', $electricianComplaint->complainant_district_id),
        'selectedMunicipalityId' => old('municipality', $electricianComplaint->complainant_municipality_id),
        'selectedBarangayId' => old('barangay', $electricianComplaint->complainant_barangay_id),
      ])
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-exclamation-circle me-2"></i>Complaint</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-md-6 col-lg-4">
        <label for="electrician" class="form-label ui-label">Electrician <span class="text-danger">*</span></label>
        <select id="electrician" class="form-select" name="electrician" style="width: 100%" required>
          <option value="">Choose...</option>
          @foreach ($electricians as $electrician)
            <option value="{{ $electrician->id }}" @selected((int) old('electrician', $electricianComplaint->electrician_id) === $electrician->id)>{{ $electrician->last_name }}, {{ $electrician->first_name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-6 col-md-3 col-lg-2">
        <label for="complaint_date" class="form-label ui-label">Date <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="complaint_date" name="complaint_date" max="{{ now()->format('Y-m-d') }}" value="{{ $dateValue('complaint_date', 'date') }}" required>
      </div>
      <div class="col-6 col-md-3 col-lg-2">
        <label for="act_of_misconduct" class="form-label ui-label">Act of Misconduct <span class="text-danger">*</span></label>
        <select id="act_of_misconduct" class="form-select" name="act_of_misconduct" required>
          <option value="">Choose...</option>
          @foreach (config('constants.act_of_misconduct') as $actOfMisconduct)
            <option value="{{ $actOfMisconduct['id'] }}" @selected((int) old('act_of_misconduct', $electricianComplaint->act_of_misconduct) === $actOfMisconduct['id'])>{{ $actOfMisconduct['name'] }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-12 col-lg-4">
        <label for="nature_of_complaint" class="form-label ui-label">Nature of Complaint <span class="text-danger">*</span></label>
        <select id="nature_of_complaint" class="form-select" name="nature_of_complaint" required>
          <option value="">Choose...</option>
          @foreach (config('constants.nature_of_complaint_barangay_electrician') as $natureOfComplaint)
            <option value="{{ $natureOfComplaint['id'] }}" @selected($selectedNature === (string) $natureOfComplaint['id'])>{{ $natureOfComplaint['name'] }}</option>
          @endforeach
          <option value="{{ ElectricianComplaint::OTHER_NATURE }}" @selected($selectedNature === ElectricianComplaint::OTHER_NATURE)>Others</option>
        </select>
      </div>
      <div class="col-12 {{ $selectedNature === ElectricianComplaint::OTHER_NATURE ? '' : 'd-none' }}" id="other_complaint_col">
        <label for="other_complaint" class="form-label ui-label">Describe the complaint <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="other_complaint" name="other_complaint" maxlength="255" value="{{ old('other_complaint', $electricianComplaint->other_nature_of_complaint) }}">
      </div>
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-gavel me-2"></i>Sanction & Status</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-md-4">
        <label for="sanction_type" class="form-label ui-label">Sanction <span class="text-danger">*</span></label>
        <select id="sanction_type" class="form-select" name="sanction_type" required>
          <option value="">Choose...</option>
          @foreach (ElectricianComplaint::SANCTION_LABELS as $sanctionValue => $sanctionName)
            <option value="{{ $sanctionValue }}" @selected($sanctionType === $sanctionValue)>{{ $sanctionName }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-6 col-md-4 suspension-field {{ $sanctionType === ElectricianComplaint::SANCTION_SUSPENSION ? '' : 'd-none' }}">
        <label for="suspension_from" class="form-label ui-label">Suspended From <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="suspension_from" name="suspension_from" value="{{ $dateValue('suspension_from', 'date_of_suspension_from') }}">
      </div>
      <div class="col-6 col-md-4 suspension-field {{ $sanctionType === ElectricianComplaint::SANCTION_SUSPENSION ? '' : 'd-none' }}">
        <label for="suspension_to" class="form-label ui-label">Suspended To <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="suspension_to" name="suspension_to" value="{{ $dateValue('suspension_to', 'date_of_suspension_to') }}">
      </div>
      <div class="col-12 col-md-4 {{ $sanctionType === ElectricianComplaint::SANCTION_REVOCATION ? '' : 'd-none' }}" id="revocation_date_col">
        <label for="revocation_date" class="form-label ui-label">Revocation Date <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="revocation_date" name="revocation_date" value="{{ $dateValue('revocation_date', 'revocation_date') }}">
      </div>
      <div class="col-12">
        <label for="sanction_remarks" class="form-label ui-label">Sanction Remarks</label>
        <input type="text" class="form-control" id="sanction_remarks" name="sanction_remarks" maxlength="255" value="{{ old('sanction_remarks', $electricianComplaint->sanction_remarks) }}">
      </div>
      <div class="col-12 col-md-4">
        <label for="status_of_complaint" class="form-label ui-label">Status <span class="text-danger">*</span></label>
        <select id="status_of_complaint" class="form-select" name="status_of_complaint" required>
          <option value="">Choose...</option>
          @foreach (ElectricianComplaint::STATUS_LABELS as $statusValue => $statusName)
            <option value="{{ $statusValue }}" @selected($complaintStatus === $statusValue)>{{ $statusName }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-12 col-md-8 {{ $complaintStatus === ElectricianComplaint::STATUS_UNRESOLVED ? '' : 'd-none' }}" id="status_explanation_col">
        <label for="status_explanation" class="form-label ui-label">Why is it un-resolved? <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="status_explanation" name="status_explanation" maxlength="255" value="{{ old('status_explanation', $electricianComplaint->status_explanation) }}">
      </div>
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-paperclip me-2"></i>Attachment & Remarks</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-md-6">
        <label for="attached_file" class="form-label ui-label">Attached File (PDF, up to 10 MB)</label>
        <input type="file" class="form-control" id="attached_file" name="attached_file" accept="application/pdf">
        @if ($electricianComplaint->file_path)
          <small class="d-block mt-1">
            <a href="{{ route('electricianComplaintAttachment', $electricianComplaint) }}" target="_blank" class="text-decoration-none"><i class="fas fa-file-pdf me-1"></i>View current file</a>
            <span class="text-muted">&middot; choosing a new file replaces it</span>
          </small>
        @endif
      </div>
      <div class="col-12 col-md-6">
        <label for="remarks" class="form-label ui-label">Remarks</label>
        <textarea class="form-control" id="remarks" name="remarks" rows="2" maxlength="255">{{ old('remarks', $electricianComplaint->remarks) }}</textarea>
      </div>
    </div>
  </div>
</div>
