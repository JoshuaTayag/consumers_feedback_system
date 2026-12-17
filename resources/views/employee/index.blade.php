@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="Employees" icon="fa-id-badge" :paginator="$employees">
    <x-slot:actions>
      @can('employee-create')
        <a class="btn btn-success btn-sm" href="{{ route('employee.create') }}"><i class="fas fa-plus"></i> New Employee</a>
      @endcan
    </x-slot:actions>

    <x-slot:filters>
      <x-list.search :action="route('employee.index')" :value="$searchText" placeholder="Name, position or login email"
                     :clear-url="route('employee.index')" :is-filtered="$searchText !== ''" />
    </x-slot:filters>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Name</th>
            <th class="d-none d-md-table-cell">Login</th>
            <th class="d-none d-sm-table-cell">Position</th>
            <th class="text-center">Signature</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($employees as $employee)
            <tr>
              <td>
                <div class="fw-semibold">{{ $employee->full_name }}</div>
                <div class="small text-muted d-sm-none">{{ $employee->position }}</div>
              </td>
              <td class="d-none d-md-table-cell text-break">
                {{ $employee->user?->email ?? '—' }}
                @if ($employee->user?->trashed())
                  <span class="badge bg-danger">Deactivated</span>
                @endif
              </td>
              <td class="d-none d-sm-table-cell">{{ $employee->position ?: '—' }}</td>
              <td class="text-center">
                @if ($employee->hasSignature())
                  <a href="{{ route('employee.signature', $employee) }}" target="_blank" rel="noopener" title="View signature"><i class="fas fa-signature text-success"></i></a>
                @else
                  <span class="badge bg-warning text-dark">Missing</span>
                @endif
              </td>
              <td>
                <div class="list-actions">
                  @can('employee-edit')
                    <a class="btn btn-sm btn-outline-warning" href="{{ route('employee.edit', $employee) }}" title="Edit"><i class="fas fa-edit"></i></a>
                  @endcan
                  @can('employee-delete')
                    <form method="POST" action="{{ route('employee.destroy', $employee) }}" data-delete-confirmation="Employee" data-record-name="{{ $employee->full_name }}">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                    </form>
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="5" message="No employees found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection
