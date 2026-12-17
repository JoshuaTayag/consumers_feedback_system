{{--
  Role name and permissions, shared by the create and edit pages.
  Needs: $role, $permissionsByModule, $selectedPermissionIds; $isAdminRole on the edit page.
--}}
@php
  $isAdminRole = $isAdminRole ?? false;
  $checkedPermissionIds = array_map('intval', old('permission', $selectedPermissionIds));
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
  <div class="card-header ui-card-header"><i class="fas fa-tag me-2"></i>Role</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-md-6">
        <label for="name" class="form-label ui-label">Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" maxlength="255"
               value="{{ old('name', $role->name) }}" @readonly($isAdminRole) required>
        @if ($isAdminRole)
          <small class="text-muted">The Admin role cannot be renamed.</small>
        @endif
      </div>
    </div>
  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
    <span><i class="fas fa-key me-2"></i>Permissions</span>
    @unless ($isAdminRole)
      <div class="form-check mb-0">
        <input class="form-check-input" type="checkbox" id="select_all_permissions">
        <label class="form-check-label" for="select_all_permissions">Select all</label>
      </div>
    @endunless
  </div>
  <div class="card-body">
    @if ($isAdminRole)
      <div class="alert alert-info py-2">
        <i class="fas fa-info-circle"></i> The Admin role always has every permission. Saving gives it any newly added permission.
      </div>
    @endif
    @error('permission')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror

    <div class="row g-3">
      @foreach ($permissionsByModule as $moduleName => $modulePermissions)
        <div class="col-12 col-md-6 col-xl-4">
          <div class="border rounded p-3 h-100" data-permission-group>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h6 class="fw-bold text-capitalize mb-0">{{ str_replace('-', ' ', $moduleName) }}</h6>
              @unless ($isAdminRole)
                <div class="form-check mb-0 small">
                  <input class="form-check-input" type="checkbox" id="group_{{ $loop->index }}" data-select-group>
                  <label class="form-check-label" for="group_{{ $loop->index }}">All</label>
                </div>
              @endunless
            </div>
            @foreach ($modulePermissions as $permission)
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="permission[]" id="permission_{{ $permission->id }}" value="{{ $permission->id }}"
                       @checked($isAdminRole || in_array($permission->id, $checkedPermissionIds, true)) @disabled($isAdminRole) data-permission>
                <label class="form-check-label" for="permission_{{ $permission->id }}">{{ $permission->name }}</label>
              </div>
            @endforeach
          </div>
        </div>
      @endforeach
    </div>
  </div>
</div>
