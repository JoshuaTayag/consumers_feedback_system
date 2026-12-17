@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="Users" icon="fa-users" :paginator="$users">
    <x-slot:actions>
      @can('user-create')
        <a class="btn btn-success btn-sm" href="{{ route('users.create') }}"><i class="fas fa-plus"></i> New User</a>
      @endcan
    </x-slot:actions>

    <x-slot:filters>
      <x-list.search :action="route('users.index')" :value="$searchText" placeholder="Name or email"
                     :clear-url="route('users.index')" :is-filtered="$searchText !== '' || $statusFilter !== '' || $roleFilter !== ''">
        <div class="col-6 col-md-3 col-lg-2">
          <select class="form-select" name="status" onchange="this.form.submit()" aria-label="Status">
            <option value="">All status</option>
            <option value="active" @selected($statusFilter === 'active')>Active</option>
            <option value="inactive" @selected($statusFilter === 'inactive')>Deactivated</option>
          </select>
        </div>
        <div class="col-6 col-md-3 col-lg-2">
          <select class="form-select" name="role" onchange="this.form.submit()" aria-label="Role">
            <option value="">All roles</option>
            @foreach ($roleNames as $roleName)
              <option value="{{ $roleName }}" @selected($roleFilter === $roleName)>{{ $roleName }}</option>
            @endforeach
          </select>
        </div>
      </x-list.search>
    </x-slot:filters>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Name</th>
            <th class="d-none d-md-table-cell">Email</th>
            <th>Roles</th>
            <th>Status</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($users as $user)
            @php($isCurrentUser = $user->is(auth()->user()))
            <tr @class(['text-muted' => $user->trashed()])>
              <td>
                <div class="fw-semibold">{{ $user->name }}</div>
                <div class="small text-muted d-md-none text-break">{{ $user->email }}</div>
                @if ($isCurrentUser)
                  <span class="badge bg-info text-dark">You</span>
                @endif
              </td>
              <td class="d-none d-md-table-cell text-break">{{ $user->email }}</td>
              <td>
                @forelse ($user->roles as $role)
                  <span class="badge bg-secondary">{{ $role->name }}</span>
                @empty
                  <span class="text-muted small">No role</span>
                @endforelse
              </td>
              <td>
                @if ($user->trashed())
                  <span class="badge bg-danger">Deactivated</span>
                @else
                  <span class="badge bg-success">Active</span>
                @endif
              </td>
              <td>
                <div class="list-actions">
                  @can('user-edit')
                    <a class="btn btn-sm btn-outline-warning" href="{{ route('users.edit', $user) }}" title="Edit"><i class="fas fa-edit"></i></a>
                  @endcan
                  @can('user-delete')
                    @unless ($isCurrentUser)
                      <form method="POST" action="{{ route('users.toggleStatus', $user) }}" data-status-confirmation
                            data-action-name="{{ $user->trashed() ? 'Activate' : 'Deactivate' }}" data-record-name="{{ $user->name }}">
                        @csrf
                        @if ($user->trashed())
                          <button type="submit" class="btn btn-sm btn-outline-success" title="Activate"><i class="fas fa-user-check"></i></button>
                        @else
                          <button type="submit" class="btn btn-sm btn-outline-danger" title="Deactivate"><i class="fas fa-user-slash"></i></button>
                        @endif
                      </form>
                    @endunless
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="5" message="No users found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection

@section('script')
<script>
  // Ask before activating or deactivating a user.
  document.addEventListener('submit', function (event) {
    const statusForm = event.target.closest('form[data-status-confirmation]');
    if (!statusForm || statusForm.dataset.confirmed === 'true') {
      return;
    }

    event.preventDefault();
    const actionName = statusForm.dataset.actionName;
    const isDeactivating = actionName === 'Deactivate';

    Swal.fire({
      title: `${actionName} user?`,
      text: isDeactivating
        ? `"${statusForm.dataset.recordName}" will no longer be able to log in.`
        : `"${statusForm.dataset.recordName}" will be able to log in again.`,
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: isDeactivating ? '#dc3545' : '#198754',
      cancelButtonColor: '#6c757d',
      confirmButtonText: `Yes, ${actionName.toLowerCase()}`,
      cancelButtonText: 'Cancel'
    }).then(function (result) {
      if (result.isConfirmed) {
        statusForm.dataset.confirmed = 'true';
        statusForm.submit();
      }
    });
  });
</script>
@endsection
