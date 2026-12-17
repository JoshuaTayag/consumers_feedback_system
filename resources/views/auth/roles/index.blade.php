@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="Roles" icon="fa-user-shield" :paginator="$roles">
    <x-slot:actions>
      @can('role-create')
        <a class="btn btn-success btn-sm" href="{{ route('roles.create') }}"><i class="fas fa-plus"></i> New Role</a>
      @endcan
    </x-slot:actions>

    <x-slot:filters>
      <x-list.search :action="route('roles.index')" :value="$searchText" placeholder="Role name"
                     :clear-url="route('roles.index')" :is-filtered="$searchText !== ''" />
    </x-slot:filters>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Name</th>
            <th class="text-center">Users</th>
            <th class="text-center d-none d-sm-table-cell">Permissions</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($roles as $role)
            @php($isAdminRole = \App\Services\UserManagement\RoleService::isAdminRole($role))
            <tr>
              <td class="fw-semibold">
                {{ $role->name }}
                @if ($isAdminRole)
                  <span class="badge bg-info text-dark">All permissions</span>
                @endif
              </td>
              <td class="text-center">{{ $role->users_count }}</td>
              <td class="text-center d-none d-sm-table-cell">{{ $role->permissions_count }}</td>
              <td>
                <div class="list-actions">
                  @can('role-edit')
                    <a class="btn btn-sm btn-outline-warning" href="{{ route('roles.edit', $role) }}" title="Edit"><i class="fas fa-edit"></i></a>
                  @endcan
                  @can('role-delete')
                    @if (! $isAdminRole && (int) $role->users_count === 0)
                      <form method="POST" action="{{ route('roles.destroy', $role) }}" data-delete-confirmation="Role" data-record-name="{{ $role->name }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                      </form>
                    @else
                      <button type="button" class="btn btn-sm btn-outline-secondary" disabled
                              title="{{ $isAdminRole ? 'The Admin role cannot be deleted' : 'Users still have this role' }}"><i class="fas fa-trash"></i></button>
                    @endif
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="4" message="No roles found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection
