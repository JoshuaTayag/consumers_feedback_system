{{--
  Electrician application fields, shared by the create and edit pages.
  Needs: $electrician (new or saved), $districts, $municipalities, $barangays, $selectedAccount.
--}}
@php
  $fieldValue = fn (string $field, string $column = null) => old($field, $electrician->{$column ?? $field});
  $dateValue = fn (string $field, string $column = null) => old($field, optional($electrician->{$column ?? $field})->format('Y-m-d') ?? $electrician->getRawOriginal($column ?? $field));
  $applicationStatus = (int) old('application_status', $electrician->application_status);
  $licenseSections = [
      'has_tesda' => ['title' => 'TESDA Certificate', 'hasLicense' => old('has_tesda', $electrician->exists && $electrician->tesda_course_title !== null), 'fields' => [
          ['course_title', 'tesda_course_title', 'Course Title', 'text', true],
          ['name_of_school', 'tesda_name_of_school', 'Name of School', 'text', false],
          ['certificate_no', 'tesda_national_certificate_no', 'National Certificate No.', 'text', true],
          ['tesda_date_issued', 'tesda_date_issued', 'Date Issued', 'date', false],
          ['tesda_validity', 'tesda_valid_until_date', 'Valid Until', 'date', false],
      ]],
      'has_rme' => ['title' => 'RME License', 'hasLicense' => old('has_rme', $electrician->exists && $electrician->rme_license_no !== null), 'fields' => [
          ['rme_license_no', 'rme_license_no', 'License No.', 'text', true],
          ['rme_license_issued_on', 'rme_issued_on', 'Issued On', 'date', false],
          ['rme_license_issued_at', 'rme_issued_at', 'Issued At', 'text', false],
          ['rme_validity', 'rme_valid_until', 'Valid Until', 'date', false],
      ]],
      'has_ree' => ['title' => 'REE License', 'hasLicense' => old('has_ree', $electrician->exists && $electrician->ree_license_no !== null), 'fields' => [
          ['ree_license_no', 'ree_license_no', 'License No.', 'text', true],
          ['ree_license_issued_on', 'ree_issued_on', 'Issued On', 'date', false],
          ['ree_license_issued_at', 'ree_issued_at', 'Issued At', 'text', false],
          ['ree_validity', 'ree_valid_until', 'Valid Until', 'date', false],
      ]],
  ];
  $educationalBackgrounds = old('educational_backgrounds', $electrician->educationalBackgrounds->map(fn ($educationalBackground) => [
      'educational_stage' => $educationalBackground->educational_stage,
      'name_of_school' => $educationalBackground->name_of_school,
      'degree_received' => $educationalBackground->degree_recieved,
      'year_graduated' => $educationalBackground->year_graduated,
  ])->all());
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
      <div class="col-12 col-md-6 col-lg-4">
        <label for="last_name" class="form-label ui-label">Last Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="last_name" name="last_name" maxlength="255" value="{{ $fieldValue('last_name') }}" required>
      </div>
      <div class="col-12 col-md-6 col-lg-2">
        <label for="name_ext" class="form-label ui-label">Name Ext.</label>
        <input type="text" class="form-control" id="name_ext" name="name_ext" maxlength="20" placeholder="Jr., III" value="{{ $fieldValue('name_ext') }}">
      </div>

      <div class="col-6 col-md-3 col-lg-2">
        <label for="sex" class="form-label ui-label">Sex <span class="text-danger">*</span></label>
        <select id="sex" class="form-select" name="sex" required>
          @foreach (\App\Models\Electrician::SEX_LABELS as $sexValue => $sexName)
            <option value="{{ $sexValue }}" @selected((string) $fieldValue('sex') === (string) $sexValue)>{{ $sexName }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-6 col-md-3 col-lg-2">
        <label for="civil_status" class="form-label ui-label">Civil Status <span class="text-danger">*</span></label>
        <select id="civil_status" class="form-select" name="civil_status" required>
          <option value="">Choose...</option>
          @foreach (config('constants.civil_status') as $civilStatus)
            <option value="{{ $civilStatus['id'] }}" @selected((string) $fieldValue('civil_status') === (string) $civilStatus['id'])>{{ $civilStatus['status_name'] }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-12 col-md-6 col-lg-2">
        <label for="date_of_birth" class="form-label ui-label">Date of Birth <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" max="{{ now()->subDay()->format('Y-m-d') }}" value="{{ $dateValue('date_of_birth') }}" required>
      </div>
      <div class="col-12 col-md-6 col-lg-3">
        <label for="email_address" class="form-label ui-label">Email Address</label>
        <input type="email" class="form-control" id="email_address" name="email_address" maxlength="255" value="{{ $fieldValue('email_address') }}">
      </div>
      <div class="col-12 col-md-6 col-lg-3">
        <label for="facebook_account" class="form-label ui-label">Facebook Account</label>
        <input type="text" class="form-control" id="facebook_account" name="facebook_account" maxlength="255" value="{{ $fieldValue('facebook_account', 'fb_account') }}">
      </div>

      <div class="col-12 col-md-6 col-lg-3">
        <label for="contact_no" class="form-label ui-label">Contact No. <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="contact_no" name="contact_no" inputmode="numeric" pattern="09[0-9]{9}" maxlength="11" placeholder="09XXXXXXXXX" value="{{ $fieldValue('contact_no', 'primary_contact_no') }}" required>
      </div>
      <div class="col-12 col-md-6 col-lg-3">
        <label for="contact_no_ext" class="form-label ui-label">Second Contact No.</label>
        <input type="text" class="form-control" id="contact_no_ext" name="contact_no_ext" inputmode="numeric" pattern="09[0-9]{9}" maxlength="11" placeholder="09XXXXXXXXX" value="{{ $fieldValue('contact_no_ext', 'secondary_contact_no') }}">
      </div>
      <div class="col-12 col-md-6 col-lg-3">
        <label for="type_of_id" class="form-label ui-label">Valid ID <span class="text-danger">*</span></label>
        <select id="type_of_id" class="form-select" name="type_of_id" required>
          <option value="">Choose...</option>
          @foreach (config('constants.valid_id') as $validId)
            <option value="{{ $validId['id'] }}" @selected((string) $fieldValue('type_of_id', 'valid_id_type') === (string) $validId['id'])>{{ $validId['name'] }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-12 col-md-6 col-lg-3">
        <label for="valid_id_no" class="form-label ui-label">Valid ID No. <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="valid_id_no" name="valid_id_no" maxlength="255" value="{{ $fieldValue('valid_id_no', 'valid_id_number') }}" required>
      </div>

      <div class="col-12 col-md-4">
        <label for="spouse_first_name" class="form-label ui-label">Spouse First Name</label>
        <input type="text" class="form-control" id="spouse_first_name" name="spouse_first_name" maxlength="255" value="{{ $fieldValue('spouse_first_name') }}">
      </div>
      <div class="col-12 col-md-4">
        <label for="spouse_middle_name" class="form-label ui-label">Spouse Middle Name</label>
        <input type="text" class="form-control" id="spouse_middle_name" name="spouse_middle_name" maxlength="255" value="{{ $fieldValue('spouse_middle_name') }}">
      </div>
      <div class="col-12 col-md-4">
        <label for="spouse_last_name" class="form-label ui-label">Spouse Last Name</label>
        <input type="text" class="form-control" id="spouse_last_name" name="spouse_last_name" maxlength="255" value="{{ $fieldValue('spouse_last_name') }}">
      </div>
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-file-signature me-2"></i>Application</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-md-6 col-lg-3">
        <label class="form-label ui-label">Application No.</label>
        <input type="text" class="form-control" value="{{ $electrician->control_number ?? 'Given when saved' }}" disabled>
      </div>
      <div class="col-6 col-md-6 col-lg-3">
        <label for="application_type" class="form-label ui-label">Application Type <span class="text-danger">*</span></label>
        <select id="application_type" class="form-select" name="application_type" required>
          @foreach (\App\Models\Electrician::TYPE_LABELS as $typeValue => $typeName)
            <option value="{{ $typeValue }}" @selected((int) $fieldValue('application_type') === $typeValue)>{{ $typeName }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-6 col-md-6 col-lg-3">
        <label for="application_status" class="form-label ui-label">Application Status <span class="text-danger">*</span></label>
        <select id="application_status" class="form-select" name="application_status" required>
          <option value="">Choose...</option>
          @foreach (\App\Models\Electrician::STATUS_LABELS as $statusValue => $statusName)
            <option value="{{ $statusValue }}" @selected($applicationStatus === $statusValue)>{{ $statusName }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-12 col-md-6 col-lg-3 {{ $applicationStatus === \App\Models\Electrician::STATUS_APPROVED ? '' : 'd-none' }}" id="date_of_application_col">
        <label for="date_of_application" class="form-label ui-label">Date of Application <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="date_of_application" name="date_of_application" max="{{ now()->format('Y-m-d') }}" value="{{ $dateValue('date_of_application') }}">
      </div>
      <div class="col-12 {{ $applicationStatus === \App\Models\Electrician::STATUS_DISAPPROVED ? '' : 'd-none' }}" id="application_remarks_col">
        <label for="application_remarks" class="form-label ui-label">Why was the application disapproved? <span class="text-danger">*</span></label>
        <textarea class="form-control" id="application_remarks" name="application_remarks" rows="2" maxlength="255">{{ $fieldValue('application_remarks', 'application_status_remarks') }}</textarea>
      </div>
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-map-marker-alt me-2"></i>Address</div>
  <div class="card-body">
    <div class="row g-3">
      @include('partials.address-fields', [
        'selectedDistrictId' => old('district', $electrician->address?->district_id),
        'selectedMunicipalityId' => old('municipality', $electrician->address?->municipality_id),
        'selectedBarangayId' => old('barangay', $electrician->address?->barangay_id),
        'isBarangayRequired' => false,
      ])
      <div class="col-12 col-md-8">
        <label for="house_no_zone_purok_sitio" class="form-label ui-label">House No. / Zone / Purok / Sitio</label>
        <input type="text" class="form-control" id="house_no_zone_purok_sitio" name="house_no_zone_purok_sitio" maxlength="255" value="{{ old('house_no_zone_purok_sitio', $electrician->address?->house_no_sitio_purok_street) }}">
      </div>
      <div class="col-12 col-md-4">
        <label for="postal_code" class="form-label ui-label">Postal Code <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="postal_code" name="postal_code" inputmode="numeric" maxlength="6" value="{{ old('postal_code', $electrician->address?->postal_code) }}" required>
      </div>
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-bolt me-2"></i>Electric Service Account</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-lg-6">
        <label for="electric_service_details" class="form-label ui-label">Account (search by account no.) <span class="text-danger">*</span></label>
        <select class="form-select" id="electric_service_details" name="electric_service_details" style="width: 100%" required>
          @if ($selectedAccount)
            <option value="{{ $selectedAccount->id }}" selected>{{ trim($selectedAccount->id.' | '.$selectedAccount->Name.' | '.$selectedAccount->Address, ' |') }}</option>
          @endif
        </select>
      </div>
      <div class="col-6 col-lg-3">
        <label for="membership_or" class="form-label ui-label">Membership OR <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="membership_or" name="membership_or" value="{{ old('membership_or', $electrician->accountDetail?->membership_or) }}" readonly required>
      </div>
      <div class="col-6 col-lg-3">
        <label for="membership_date" class="form-label ui-label">Membership Date <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="membership_date" name="membership_date" value="{{ old('membership_date', $electrician->accountDetail?->membership_date?->format('Y-m-d')) }}" readonly required>
      </div>
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header d-flex justify-content-between align-items-center">
    <span><i class="fas fa-graduation-cap me-2"></i>Educational Background</span>
    <button type="button" class="btn btn-sm btn-outline-primary" id="add_school"><i class="fas fa-plus"></i> Add School</button>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table align-middle mb-0" id="educational_backgrounds">
        <thead>
          <tr>
            <th style="min-width: 150px">Stage</th>
            <th style="min-width: 200px">Name of School</th>
            <th style="min-width: 180px">Degree Received</th>
            <th style="min-width: 110px">Year Graduated</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($educationalBackgrounds as $rowIndex => $educationalBackground)
            @include('electrician._school_row', ['rowIndex' => $rowIndex, 'educationalBackground' => $educationalBackground])
          @endforeach
        </tbody>
      </table>
    </div>
    <p class="text-muted small mb-0 mt-2 {{ count($educationalBackgrounds) ? 'd-none' : '' }}" id="no_schools">No school added yet.</p>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-id-card me-2"></i>Licenses & Certificates</div>
  <div class="card-body">
    @foreach ($licenseSections as $checkboxName => $licenseSection)
      <div class="form-check form-switch mb-2">
        <input type="hidden" name="{{ $checkboxName }}" value="0">
        <input type="checkbox" class="form-check-input license-toggle" id="{{ $checkboxName }}" name="{{ $checkboxName }}" value="1"
               data-target="#{{ $checkboxName }}_fields" @checked((bool) $licenseSection['hasLicense'])>
        <label class="form-check-label fw-semibold" for="{{ $checkboxName }}">Has {{ $licenseSection['title'] }}</label>
      </div>
      <div class="row g-3 mb-3 {{ $licenseSection['hasLicense'] ? '' : 'd-none' }}" id="{{ $checkboxName }}_fields">
        @foreach ($licenseSection['fields'] as [$fieldName, $columnName, $label, $inputType, $isRequired])
          <div class="col-12 col-md-6 col-lg">
            <label for="{{ $fieldName }}" class="form-label ui-label">{{ $label }} @if ($isRequired)<span class="text-danger">*</span>@endif</label>
            <input type="{{ $inputType }}" class="form-control" id="{{ $fieldName }}" name="{{ $fieldName }}" maxlength="255" data-required="{{ $isRequired ? '1' : '0' }}"
                   value="{{ $inputType === 'date' ? $dateValue($fieldName, $columnName) : $fieldValue($fieldName, $columnName) }}">
          </div>
        @endforeach
      </div>
    @endforeach
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-comment me-2"></i>Remarks</div>
  <div class="card-body">
    <textarea class="form-control" id="remarks" name="remarks" rows="2" maxlength="255" aria-label="Remarks">{{ $fieldValue('remarks') }}</textarea>
  </div>
</div>
