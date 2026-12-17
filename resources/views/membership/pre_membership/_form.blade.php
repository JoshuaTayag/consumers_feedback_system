{{--
  Pre-membership Seminar attendee fields, shared by the create and edit pages.
  Needs: $preMember, $districts, $municipalities, $barangays, $selectedDistrictId, $selectedMunicipalityId, $selectedBarangayId.
--}}
@php
  $fieldValue = fn (string $field) => old($field, $preMember->{$field});
  $savedKind = match (true) {
      ! $preMember->exists => \App\Http\Requests\Membership\PreMembershipRequest::KIND_SINGLE,
      (bool) $preMember->juridical => \App\Http\Requests\Membership\PreMembershipRequest::KIND_JURIDICAL,
      (bool) $preMember->joint => \App\Http\Requests\Membership\PreMembershipRequest::KIND_JOINT,
      default => \App\Http\Requests\Membership\PreMembershipRequest::KIND_SINGLE,
  };
  $membershipKind = old('membership_kind', $savedKind);
  $withSavedValue = fn (array $options, ?string $savedValue) => array_values(array_unique(array_filter([...array_map('trim', $options), trim((string) $savedValue)])));
  $placeOptions = $withSavedValue(config('membership.pms_places'), $preMember->place_conducted);
  $conductorOptions = $withSavedValue(config('membership.pms_conductors'), $preMember->pms_conductor);
  $timeOptions = config('membership.pms_times');
  $savedTime = $preMember->date_and_time_conducted?->format('H:i');
  if ($savedTime && ! array_key_exists($savedTime, $timeOptions)) {
      $timeOptions[$savedTime] = $preMember->date_and_time_conducted->format('h:i A');
  }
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
  <div class="card-header ui-card-header"><i class="fas fa-user me-2"></i>Attendee</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-md-4">
        <label for="first_name" class="form-label ui-label">First Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="first_name" name="first_name" maxlength="255" value="{{ $fieldValue('first_name') }}" required>
      </div>
      <div class="col-12 col-md-4">
        <label for="middle_name" class="form-label ui-label">Middle Name</label>
        <input type="text" class="form-control" id="middle_name" name="middle_name" maxlength="255" value="{{ $fieldValue('middle_name') }}">
      </div>
      <div class="col-12 col-md-4">
        <label for="last_name" class="form-label ui-label">Last Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="last_name" name="last_name" maxlength="255" value="{{ $fieldValue('last_name') }}" required>
      </div>
      <div class="col-6 col-md-4">
        <label for="date_of_birth" class="form-label ui-label">Date of Birth <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" max="{{ now()->subDay()->format('Y-m-d') }}" value="{{ old('date_of_birth', $preMember->hasPlaceholderDateOfBirth() ? null : $preMember->date_of_birth?->format('Y-m-d')) }}" required>
        @if ($preMember->hasPlaceholderDateOfBirth())
          <small class="text-warning-emphasis">No real date of birth was saved before. Please enter it.</small>
        @endif
      </div>
      <div class="col-6 col-md-4">
        <label for="contact_no" class="form-label ui-label">Contact No.</label>
        <input type="tel" class="form-control" id="contact_no" name="contact_no" maxlength="11" placeholder="09XXXXXXXXX" inputmode="numeric" value="{{ $fieldValue('contact_no') }}">
      </div>
      <div class="col-12 col-md-4">
        <label class="form-label ui-label d-block">Membership <span class="text-danger">*</span></label>
        <div class="btn-group w-100" role="group" aria-label="Membership">
          @foreach (\App\Http\Requests\Membership\PreMembershipRequest::KIND_LABELS as $kindValue => $kindName)
            <input type="radio" class="btn-check membership-kind" name="membership_kind" id="membership_kind_{{ $kindValue }}" value="{{ $kindValue }}" autocomplete="off" @checked($membershipKind === $kindValue)>
            <label class="btn btn-outline-primary" for="membership_kind_{{ $kindValue }}">{{ $kindName }}</label>
          @endforeach
        </div>
      </div>
      <div class="col-12 col-md-4 {{ $membershipKind === \App\Http\Requests\Membership\PreMembershipRequest::KIND_JOINT ? '' : 'd-none' }}" id="spouse_col">
        <label for="spouse" class="form-label ui-label">Spouse <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="spouse" name="spouse" maxlength="255" value="{{ $fieldValue('spouse') }}" @required($membershipKind === \App\Http\Requests\Membership\PreMembershipRequest::KIND_JOINT)>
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
        <input type="text" class="form-control" id="sitio" name="sitio" maxlength="255" value="{{ $fieldValue('sitio') }}">
      </div>
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-chalkboard-teacher me-2"></i>Seminar</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-md-6">
        <label for="place_conducted" class="form-label ui-label">Place Conducted <span class="text-danger">*</span></label>
        <select id="place_conducted" class="form-select" name="place_conducted" required>
          <option value="">Choose...</option>
          @foreach ($placeOptions as $placeName)
            <option value="{{ $placeName }}" @selected(trim((string) old('place_conducted', $preMember->place_conducted)) === $placeName)>{{ $placeName }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-12 col-md-6">
        <label for="pms_conductor" class="form-label ui-label">PMS Conductor <span class="text-danger">*</span></label>
        <select id="pms_conductor" class="form-select" name="pms_conductor" required>
          <option value="">Choose...</option>
          @foreach ($conductorOptions as $conductorName)
            <option value="{{ $conductorName }}" @selected(trim((string) old('pms_conductor', $preMember->pms_conductor)) === $conductorName)>{{ $conductorName }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-6 col-md-3">
        <label for="date_conducted" class="form-label ui-label">Date <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="date_conducted" name="date_conducted" value="{{ old('date_conducted', $preMember->date_and_time_conducted?->format('Y-m-d')) }}" required>
      </div>
      <div class="col-6 col-md-3">
        <label for="time_conducted" class="form-label ui-label">Time <span class="text-danger">*</span></label>
        <select id="time_conducted" class="form-select" name="time_conducted" required>
          <option value="">Choose...</option>
          @foreach ($timeOptions as $timeValue => $timeLabel)
            <option value="{{ $timeValue }}" @selected(old('time_conducted', $savedTime) === $timeValue)>{{ $timeLabel }}</option>
          @endforeach
        </select>
      </div>
    </div>
  </div>
</div>
