{{--
  Employee fields, shared by the create and edit pages.
  Needs: $employee, $userOptions.
--}}
@php($maxSignatureMegabytes = \App\Http\Requests\UserManagement\EmployeeRequest::MAX_SIGNATURE_KILOBYTES / 1024)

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
  <div class="card-header ui-card-header"><i class="fas fa-user me-2"></i>Name</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-4 col-md-2">
        <label for="prefix" class="form-label ui-label">Prefix</label>
        <input type="text" class="form-control" id="prefix" name="prefix" maxlength="50" placeholder="e.g. Engr." value="{{ old('prefix', $employee->prefix) }}">
      </div>
      <div class="col-8 col-md-4">
        <label for="first_name" class="form-label ui-label">First Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('first_name') is-invalid @enderror" id="first_name" name="first_name" maxlength="255" value="{{ old('first_name', $employee->first_name) }}" required>
      </div>
      <div class="col-12 col-md-3">
        <label for="middle_name" class="form-label ui-label">Middle Name</label>
        <input type="text" class="form-control" id="middle_name" name="middle_name" maxlength="255" value="{{ old('middle_name', $employee->middle_name) }}">
      </div>
      <div class="col-8 col-md-3">
        <label for="last_name" class="form-label ui-label">Last Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('last_name') is-invalid @enderror" id="last_name" name="last_name" maxlength="255" value="{{ old('last_name', $employee->last_name) }}" required>
      </div>
      <div class="col-4 col-md-2">
        <label for="suffix" class="form-label ui-label">Suffix</label>
        <input type="text" class="form-control" id="suffix" name="suffix" maxlength="50" placeholder="e.g. , MBA" value="{{ old('suffix', $employee->suffix) }}">
      </div>
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-briefcase me-2"></i>Work</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-md-6">
        <label for="user_id" class="form-label ui-label">Login <span class="text-danger">*</span></label>
        <select class="form-select @error('user_id') is-invalid @enderror" id="user_id" name="user_id" required>
          <option value="">Choose a login</option>
          @foreach ($userOptions as $userId => $userLabel)
            <option value="{{ $userId }}" @selected((string) old('user_id', $employee->user_id) === (string) $userId)>{{ $userLabel }}</option>
          @endforeach
        </select>
        <small class="text-muted">Only logins that are not linked to another employee are listed.</small>
      </div>
      <div class="col-12 col-md-6">
        <label for="position" class="form-label ui-label">Position</label>
        <input type="text" class="form-control" id="position" name="position" maxlength="255" placeholder="e.g. General Manager" value="{{ old('position', $employee->position) }}">
      </div>
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-signature me-2"></i>Signature</div>
  <div class="card-body">
    <div class="row g-3 align-items-center">
      @if ($employee->exists && $employee->hasSignature())
        <div class="col-12 col-md-4">
          <div class="border rounded p-2 text-center bg-white">
            <img src="{{ route('employee.signature', $employee) }}" alt="Current signature" class="img-fluid" style="max-height: 90px;">
          </div>
          <small class="text-muted">Current signature</small>
        </div>
      @endif
      <div class="col-12 col-md-8">
        <label for="signature_path" class="form-label ui-label">
          {{ $employee->exists ? 'Replace Signature' : 'Signature' }} @unless ($employee->exists)<span class="text-danger">*</span>@endunless
        </label>
        <input type="file" class="form-control @error('signature_path') is-invalid @enderror" id="signature_path" name="signature_path" accept=".jpg,.jpeg,.png,.gif" @required(! $employee->exists)>
        <small class="text-muted">JPG, PNG or GIF, up to {{ $maxSignatureMegabytes }} MB. It is printed on the MRF and change meter documents.@if ($employee->exists) Leave empty to keep the current one.@endif</small>
      </div>
    </div>
  </div>
</div>
