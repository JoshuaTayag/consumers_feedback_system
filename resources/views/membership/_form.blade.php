{{--
  Member fields, shared by the create and edit pages. Limits follow the legacy table's column sizes.
  Needs: $member, $districts, $municipalities, $barangays, $selectedDistrictId, $selectedMunicipalityId, $selectedBarangayId.
--}}
@php
  $sizes = \App\Models\Membership::COLUMN_SIZES;
  $fieldValue = fn (string $field, string $column) => old($field, $member->exists ? $member->text($column) : null);
  $isJoint = (bool) old('joint', $member->Joint);
  $savedStatus = $member->exists ? $member->text('Status') : '';
  $savedType = $member->exists ? $member->text('MemType') : '';
  $statusOptions = array_values(array_unique(array_filter([...\App\Models\Membership::statusOptions(), $savedStatus])));
  $typeOptions = array_values(array_unique(array_filter([...\App\Models\Membership::typeOptions(), $savedType])));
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
  <div class="card-header ui-card-header"><i class="fas fa-receipt me-2"></i>Membership</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-6 col-md-3">
        <label for="or_no" class="form-label ui-label">OR No. <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="or_no" name="or_no" maxlength="{{ $sizes['OR No'] }}" value="{{ $fieldValue('or_no', 'OR No') }}" required>
      </div>
      <div class="col-6 col-md-3">
        <label for="or_no_issued" class="form-label ui-label">OR Date Issued <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="or_no_issued" name="or_no_issued" max="{{ now()->format('Y-m-d') }}" value="{{ old('or_no_issued', $member->{'OR No Issued'}?->format('Y-m-d')) }}" required>
      </div>
      <div class="col-12 col-md-3">
        <label for="membership_type" class="form-label ui-label">Member Type</label>
        <select id="membership_type" class="form-select" name="membership_type">
          <option value="">None</option>
          @foreach ($typeOptions as $typeName)
            <option value="{{ $typeName }}" @selected(old('membership_type', $savedType) === $typeName)>{{ $typeName }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-12 col-md-3">
        <label for="membership_status" class="form-label ui-label">Status</label>
        <select id="membership_status" class="form-select" name="membership_status">
          <option value="">None</option>
          @foreach ($statusOptions as $statusName)
            <option value="{{ $statusName }}" @selected(old('membership_status', $savedStatus) === $statusName)>{{ $statusName }}</option>
          @endforeach
        </select>
      </div>
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-user me-2"></i>Member</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-md-4">
        <label for="first_name" class="form-label ui-label">First Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="first_name" name="first_name" maxlength="{{ $sizes['First Name'] }}" value="{{ $fieldValue('first_name', 'First Name') }}" required>
      </div>
      <div class="col-12 col-md-4">
        <label for="middle_name" class="form-label ui-label">Middle Name</label>
        <input type="text" class="form-control" id="middle_name" name="middle_name" maxlength="{{ $sizes['Middle Name'] }}" value="{{ $fieldValue('middle_name', 'Middle Name') }}">
      </div>
      <div class="col-12 col-md-4">
        <label for="last_name" class="form-label ui-label">Last Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="last_name" name="last_name" maxlength="{{ $sizes['Last Name'] }}" value="{{ $fieldValue('last_name', 'Last Name') }}" required>
      </div>
      <div class="col-6 col-md-4">
        <label for="date_of_birth" class="form-label ui-label">Date of Birth <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" max="{{ now()->subDay()->format('Y-m-d') }}" value="{{ old('date_of_birth', $member->DateBirth?->format('Y-m-d')) }}" required>
      </div>
      <div class="col-6 col-md-4">
        <label for="contact_no" class="form-label ui-label">Contact No. <span class="text-danger">*</span></label>
        <input type="tel" class="form-control" id="contact_no" name="contact_no" maxlength="11" placeholder="09XXXXXXXXX" inputmode="numeric" value="{{ $fieldValue('contact_no', 'Celphone') }}" required>
      </div>
      <div class="col-12 col-md-4 d-flex align-items-end">
        <div class="form-check form-switch mb-2">
          <input type="hidden" name="joint" value="0">
          <input class="form-check-input" type="checkbox" role="switch" id="joint" name="joint" value="1" @checked($isJoint)>
          <label class="form-check-label" for="joint">Joint membership</label>
        </div>
      </div>
      <div class="col-12 col-md-4 {{ $isJoint ? '' : 'd-none' }}" id="spouse_col">
        <label for="spouse" class="form-label ui-label">Joint Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="spouse" name="spouse" maxlength="{{ $sizes['Joint Name'] }}" value="{{ $fieldValue('spouse', 'Joint Name') }}" @required($isJoint)>
      </div>
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-map-marker-alt me-2"></i>Address</div>
  <div class="card-body">
    <div class="row g-3">
      @include('partials.address-fields', ['isBarangayRequired' => false])
      <div class="col-12 col-md-4">
        <label for="sitio" class="form-label ui-label">Sitio</label>
        <input type="text" class="form-control" id="sitio" name="sitio" maxlength="{{ $sizes['Sitio'] }}" value="{{ $fieldValue('sitio', 'Sitio') }}">
      </div>
      @if ($member->exists && ! $selectedDistrictId)
        <div class="col-12">
          <div class="alert alert-warning py-2 mb-0">Saved address: <strong>{{ $member->fullAddress() ?: 'none' }}</strong>. It doesn't match the address lists; please pick it again.</div>
        </div>
      @endif
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-sticky-note me-2"></i>Remarks</div>
  <div class="card-body">
    <textarea class="form-control" id="remarks" name="remarks" rows="2" maxlength="{{ $sizes['Remarks'] }}" aria-label="Remarks">{{ $fieldValue('remarks', 'Remarks') }}</textarea>
  </div>
</div>
