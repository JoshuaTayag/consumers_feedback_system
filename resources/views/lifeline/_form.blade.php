{{--
  Lifeline application fields, shared by the create and edit pages.
  Needs: $lifeline (new or saved), $districts, $municipalities, $barangays, $selectedAccount.
--}}
@php
  $fieldValue = fn (string $field, ?string $column = null) => old($field, $lifeline->{$column ?? $field});
  $dateValue = fn (string $field, ?string $column = null) => old($field, $lifeline->{$column ?? $field}?->format('Y-m-d'));
  $applicantType = old('applicant_type', $lifeline->exists ? $lifeline->applicantType() : \App\Models\Lifeline::TYPE_FOUR_PS);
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
  <div class="card-header ui-card-header"><i class="fas fa-users me-2"></i>Applicant Type</div>
  <div class="card-body">
    <div class="btn-group w-100 flex-wrap" role="group" aria-label="Applicant type">
      @foreach (\App\Models\Lifeline::TYPE_LABELS as $typeValue => $typeName)
        <input type="radio" class="btn-check applicant-type" name="applicant_type" id="applicant_type_{{ $typeValue }}" value="{{ $typeValue }}" autocomplete="off" @checked($applicantType === $typeValue)>
        <label class="btn btn-outline-primary" for="applicant_type_{{ $typeValue }}">{{ $typeName }} Applicant</label>
      @endforeach
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-user me-2"></i>Personal Information</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-md-6 col-lg-3">
        <label for="first_name" class="form-label ui-label">First Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="first_name" name="first_name" maxlength="255" value="{{ $fieldValue('first_name') }}" required>
      </div>
      <div class="col-12 col-md-6 col-lg-3">
        <label for="middle_name" class="form-label ui-label">Middle Name</label>
        <input type="text" class="form-control" id="middle_name" name="middle_name" maxlength="255" value="{{ $fieldValue('middle_name') }}">
      </div>
      <div class="col-12 col-md-6 col-lg-3">
        <label for="last_name" class="form-label ui-label">Last Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="last_name" name="last_name" maxlength="255" value="{{ $fieldValue('last_name') }}" required>
      </div>
      <div class="col-12 col-md-6 col-lg-3">
        <label for="maiden_name" class="form-label ui-label">Maiden Name</label>
        <input type="text" class="form-control" id="maiden_name" name="maiden_name" maxlength="255" value="{{ $fieldValue('maiden_name') }}">
      </div>

      <div class="col-12 col-md-6 col-lg-3">
        <label for="date_of_birth" class="form-label ui-label">Date of Birth <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" max="{{ now()->subDay()->format('Y-m-d') }}" value="{{ $dateValue('date_of_birth') }}" required>
      </div>
      <div class="col-12 col-md-6 col-lg-3">
        <label for="marital_status" class="form-label ui-label">Marital Status <span class="text-danger">*</span></label>
        <select id="marital_status" class="form-select" name="marital_status" required>
          <option value="">Choose...</option>
          @foreach (config('constants.civil_status') as $civilStatus)
            <option value="{{ $civilStatus['id'] }}" @selected((string) $fieldValue('marital_status') === (string) $civilStatus['id'])>{{ $civilStatus['status_name'] }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-12 col-md-6 col-lg-3">
        <label for="contact_no" class="form-label ui-label">Contact No.</label>
        <input type="tel" class="form-control" id="contact_no" name="contact_no" maxlength="11" placeholder="09XXXXXXXXX" inputmode="numeric" value="{{ $fieldValue('contact_no') }}">
      </div>
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-map-marker-alt me-2"></i>Address</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-md-6">
        <label for="house_no_zone_purok_sitio" class="form-label ui-label">House No. / Zone / Purok / Sitio</label>
        <input type="text" class="form-control" id="house_no_zone_purok_sitio" name="house_no_zone_purok_sitio" maxlength="255" value="{{ $fieldValue('house_no_zone_purok_sitio') }}">
      </div>
      <div class="col-12 col-md-6">
        <label for="street" class="form-label ui-label">Street</label>
        <input type="text" class="form-control" id="street" name="street" maxlength="255" value="{{ $fieldValue('street') }}">
      </div>
      @include('partials.address-fields', [
          'selectedDistrictId' => old('district', $lifeline->district_id),
          'selectedMunicipalityId' => old('municipality', $lifeline->municipality_id),
          'selectedBarangayId' => old('barangay', $lifeline->barangay_id),
          'isBarangayRequired' => false,
      ])
      <div class="col-6 col-md-4">
        <label for="postal_code" class="form-label ui-label">Postal Code <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="postal_code" name="postal_code" maxlength="6" inputmode="numeric" value="{{ $fieldValue('postal_code') }}" required>
      </div>
      <div class="col-12 col-md-4">
        <label for="ownership" class="form-label ui-label">Ownership <span class="text-danger">*</span></label>
        <select id="ownership" class="form-select" name="ownership" required>
          <option value="">Choose...</option>
          @foreach (config('constants.ownership') as $ownershipOption)
            <option value="{{ $ownershipOption['id'] }}" @selected((string) $fieldValue('ownership') === (string) $ownershipOption['id'])>{{ $ownershipOption['name'] }}</option>
          @endforeach
        </select>
      </div>
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-bolt me-2"></i>Electric Service Account</div>
  <div class="card-body">
    @if ($lifeline->exists)
      <label class="form-label ui-label">Account</label>
      <div class="form-control-plaintext fw-bold">{{ $selectedAccount ? trim($selectedAccount->id.' | '.$selectedAccount->Name.' | '.$selectedAccount->Address, ' |') : $lifeline->account_no }}</div>
      <small class="text-muted">The account cannot be changed. Delete this application and create a new one if it is wrong.</small>
    @else
      <label for="electric_service_details" class="form-label ui-label">Account (search by account no.) <span class="text-danger">*</span></label>
      <select class="form-select" id="electric_service_details" name="electric_service_details" style="width: 100%" required>
        @if ($selectedAccount)
          <option value="{{ $selectedAccount->id }}" selected>{{ trim($selectedAccount->id.' | '.$selectedAccount->Name.' | '.$selectedAccount->Address, ' |') }}</option>
        @endif
      </select>
      <small class="text-muted">Accounts that already have a pending or approved application cannot be picked.</small>
    @endif
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-id-card me-2"></i>Application Details</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-md-6 col-lg-3">
        <label for="type_of_id" class="form-label ui-label">Type of Valid ID <span class="text-danger">*</span></label>
        <select id="type_of_id" class="form-select" name="type_of_id" required>
          <option value="">Choose...</option>
          @foreach (config('constants.valid_id') as $validId)
            <option value="{{ $validId['id'] }}" @selected((string) $fieldValue('type_of_id', 'valid_id_type') === (string) $validId['id'])>{{ $validId['name'] }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-12 col-md-6 col-lg-3">
        <label for="id_no" class="form-label ui-label">Valid ID No. <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="id_no" name="id_no" maxlength="255" value="{{ $fieldValue('id_no', 'valid_id_no') }}" required>
      </div>
      <div class="col-12 col-md-6 col-lg-3">
        <label for="date_of_application" class="form-label ui-label">Date of Application <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="date_of_application" name="date_of_application" min="2023-01-01" max="{{ now()->format('Y-m-d') }}" value="{{ $dateValue('date_of_application') }}" required>
      </div>

      <div class="col-12 col-md-6 col-lg-3" data-applicant-type="{{ \App\Models\Lifeline::TYPE_FOUR_PS }}">
        <label for="household_id_no" class="form-label ui-label">4Ps Household ID No. <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="household_id_no" name="household_id_no" maxlength="255" value="{{ $fieldValue('household_id_no', 'pppp_id') }}" data-required="1">
      </div>

      <div class="col-12 col-md-6 col-lg-3" data-applicant-type="{{ \App\Models\Lifeline::TYPE_NON_FOUR_PS }}">
        <label for="swdo_certificate_no" class="form-label ui-label">SWDO Certificate No. <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="swdo_certificate_no" name="swdo_certificate_no" maxlength="255" value="{{ $fieldValue('swdo_certificate_no') }}" data-required="1">
      </div>
      <div class="col-12 col-md-6 col-lg-3" data-applicant-type="{{ \App\Models\Lifeline::TYPE_NON_FOUR_PS }}">
        <label for="annual_income" class="form-label ui-label">Annual Income <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="annual_income" name="annual_income" inputmode="decimal" value="{{ $fieldValue('annual_income') }}" data-required="1">
      </div>
      <div class="col-6 col-lg-3" data-applicant-type="{{ \App\Models\Lifeline::TYPE_NON_FOUR_PS }}">
        <label for="validity_period_from" class="form-label ui-label">Validity From <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="validity_period_from" name="validity_period_from" value="{{ $dateValue('validity_period_from') }}" data-required="1">
      </div>
      <div class="col-6 col-lg-3" data-applicant-type="{{ \App\Models\Lifeline::TYPE_NON_FOUR_PS }}">
        <label for="validity_period_to" class="form-label ui-label">Validity To <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="validity_period_to" name="validity_period_to" value="{{ $dateValue('validity_period_to') }}" data-required="1">
      </div>
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-user-friends me-2"></i>Representative &amp; Remarks</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-md-6">
        <label for="representative_fullname" class="form-label ui-label">Representative Full Name</label>
        <input type="text" class="form-control" id="representative_fullname" name="representative_fullname" maxlength="255" value="{{ $fieldValue('representative_fullname', 'representative_full_name') }}">
      </div>
      <div class="col-12 col-md-6">
        <label for="representative_id_no" class="form-label ui-label">Representative ID No.</label>
        <input type="text" class="form-control" id="representative_id_no" name="representative_id_no" maxlength="255" value="{{ $fieldValue('representative_id_no') }}">
      </div>
      <div class="col-12">
        <label for="remarks" class="form-label ui-label">Remarks</label>
        <textarea class="form-control" id="remarks" name="remarks" rows="2" maxlength="255">{{ $fieldValue('remarks') }}</textarea>
      </div>
    </div>
  </div>
</div>
