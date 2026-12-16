{{-- Activity fields, shared by the create and edit pages. Needs: $electricianActivity, $districts, $selectedAttendees. --}}
@php
  $timeValue = fn (string $field, string $column) => old($field, $electricianActivity->{$column} ? substr((string) $electricianActivity->{$column}, 0, 5) : null);
  $selectedParticipants = (string) old('participants', $electricianActivity->target_participants);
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
  <div class="card-header ui-card-header"><i class="fas fa-calendar-check me-2"></i>Activity Details</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-lg-6">
        <label for="name_of_activity" class="form-label ui-label">Name of Activity <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="name_of_activity" name="name_of_activity" maxlength="255" value="{{ old('name_of_activity', $electricianActivity->activity_name) }}" required>
      </div>
      <div class="col-12 col-lg-6">
        <label for="conducted_by" class="form-label ui-label">Conducted By <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="conducted_by" name="conducted_by" maxlength="255" value="{{ old('conducted_by', $electricianActivity->facilited_by) }}" required>
      </div>
      <div class="col-6 col-md-3">
        <label for="date_of_activity_start" class="form-label ui-label">Start Date <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="date_of_activity_start" name="date_of_activity_start" value="{{ old('date_of_activity_start', $electricianActivity->date_conducted_from?->format('Y-m-d')) }}" required>
      </div>
      <div class="col-6 col-md-3">
        <label for="date_of_activity_end" class="form-label ui-label">End Date <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="date_of_activity_end" name="date_of_activity_end" value="{{ old('date_of_activity_end', $electricianActivity->date_conducted_to?->format('Y-m-d')) }}" required>
      </div>
      <div class="col-6 col-md-3">
        <label for="time_conducted_start" class="form-label ui-label">Start Time <span class="text-danger">*</span></label>
        <input type="time" class="form-control" id="time_conducted_start" name="time_conducted_start" value="{{ $timeValue('time_conducted_start', 'time_conducted_from') }}" required>
      </div>
      <div class="col-6 col-md-3">
        <label for="time_conducted_end" class="form-label ui-label">End Time <span class="text-danger">*</span></label>
        <input type="time" class="form-control" id="time_conducted_end" name="time_conducted_end" value="{{ $timeValue('time_conducted_end', 'time_conducted_to') }}" required>
      </div>
      <div class="col-12 col-md-8">
        <label for="venue" class="form-label ui-label">Venue <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="venue" name="venue" maxlength="255" value="{{ old('venue', $electricianActivity->venue) }}" required>
      </div>
      <div class="col-12 col-md-4">
        <label for="participants" class="form-label ui-label">Target Participants <span class="text-danger">*</span></label>
        <select id="participants" class="form-select" name="participants" required>
          <option value="">Choose...</option>
          @foreach ($districts as $district)
            <option value="{{ $district->id }}" @selected($selectedParticipants === (string) $district->id)>{{ $district->district_name }}</option>
          @endforeach
          <option value="{{ \App\Models\BarangayElectrician\ElectricianActivity::ALL_DISTRICTS }}" @selected($selectedParticipants === (string) \App\Models\BarangayElectrician\ElectricianActivity::ALL_DISTRICTS)>All districts</option>
        </select>
      </div>
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-users me-2"></i>Attendees</div>
  <div class="card-body">
    <label for="attendees" class="form-label ui-label">Electricians who attended <span class="text-danger">*</span></label>
    <select class="form-select" id="attendees" name="attendees[]" multiple="multiple" style="width: 100%" required>
      @foreach ($selectedAttendees as $attendee)
        <option value="{{ $attendee->id }}" selected>{{ $attendee->last_name }}, {{ $attendee->first_name }} ({{ $attendee->control_number }})</option>
      @endforeach
    </select>
    <small class="text-muted">Search by name or application no.</small>
  </div>
</div>
