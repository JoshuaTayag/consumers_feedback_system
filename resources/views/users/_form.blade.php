{{--
  Login fields, shared by the create and edit pages.
  Needs: $user, $roleNames, $selectedRoleNames, $isEditingSelf.
--}}
@php($checkedRoleNames = old('roles', $selectedRoleNames))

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
  <div class="card-header ui-card-header"><i class="fas fa-user me-2"></i>Account</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-md-6">
        <label for="name" class="form-label ui-label">Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" maxlength="255" value="{{ old('name', $user->name) }}" required>
      </div>
      <div class="col-12 col-md-6">
        <label for="email" class="form-label ui-label">Email <span class="text-danger">*</span></label>
        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" maxlength="255" value="{{ old('email', $user->email) }}" required autocomplete="off">
      </div>
      <div class="col-12 col-md-6">
        <label for="password" class="form-label ui-label">Password @unless ($user->exists)<span class="text-danger">*</span>@endunless</label>
        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" minlength="8" autocomplete="new-password" @required(! $user->exists)>
        <small class="text-muted">At least 8 characters.@if ($user->exists) Leave blank to keep the current password.@endif</small>
      </div>
      <div class="col-12 col-md-6">
        <label for="password_confirmation" class="form-label ui-label">Confirm Password @unless ($user->exists)<span class="text-danger">*</span>@endunless</label>
        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password" @required(! $user->exists)>
      </div>
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-user-shield me-2"></i>Roles</div>
  <div class="card-body">
    @if ($isEditingSelf)
      <div class="d-flex flex-wrap gap-1 mb-2">
        @forelse ($selectedRoleNames as $roleName)
          <span class="badge bg-secondary">{{ $roleName }}</span>
        @empty
          <span class="text-muted">No role</span>
        @endforelse
      </div>
      <small class="text-muted"><i class="fas fa-info-circle"></i> You cannot change your own roles. Ask another administrator if you need a change.</small>
    @else
      <div class="row g-2">
        @foreach ($roleNames as $roleName)
          <div class="col-12 col-sm-6 col-lg-3">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="roles[]" id="role_{{ $loop->index }}" value="{{ $roleName }}" @checked(in_array($roleName, $checkedRoleNames, true))>
              <label class="form-check-label" for="role_{{ $loop->index }}">{{ $roleName }}</label>
            </div>
          </div>
        @endforeach
      </div>
      @error('roles')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    @endif
  </div>
</div>
