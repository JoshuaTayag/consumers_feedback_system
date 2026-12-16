@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="Change Meter Contractors" icon="fa-hard-hat" :paginator="$contractors">
    @can('change-meter-contractor-create')
      <x-slot:actions>
        <a class="btn btn-success btn-sm" href="{{ route('change-meter-contractor.create') }}"><i class="fas fa-plus"></i> Create New Record</a>
      </x-slot:actions>
    @endcan

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>No.</th>
            <th>Team Lead</th>
            <th>Name</th>
            <th class="d-none d-lg-table-cell">Address</th>
            <th>Mobile No.</th>
            <th class="d-none d-md-table-cell">Account</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($contractors as $contractor)
            <tr>
              <td>{{ $contractors->firstItem() + $loop->index }}</td>
              <td>{{ $contractor->teamLeadContractor?->contractor_team_leader_full_name }}</td>
              <td class="fw-bold">{{ $contractor->full_name }}</td>
              <td class="d-none d-lg-table-cell">{{ $contractor->address }}</td>
              <td class="text-nowrap">{{ $contractor->mobile_number }}</td>
              <td class="d-none d-md-table-cell">{{ $contractor->email_account }}</td>
              <td>
                <div class="list-actions">
                  @can('change-meter-contractor-edit')
                    <a class="btn btn-sm btn-outline-warning" href="{{ route('change-meter-contractor.edit', $contractor) }}" title="Edit"><i class="fas fa-edit"></i></a>
                  @endcan
                  @can('change-meter-contractor-delete')
                    <form method="POST" action="{{ route('change-meter-contractor.destroy', $contractor) }}" data-delete-confirmation="Contractor" data-record-name="{{ $contractor->full_name }}">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                    </form>
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="7" message="No contractors found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection
