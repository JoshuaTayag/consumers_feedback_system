@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="Contractor Team Leads" icon="fa-users" :paginator="$leadContractors">
    @can('change-meter-contractor-create')
      <x-slot:actions>
        <a class="btn btn-success btn-sm" href="{{ route('change-meter-lead-contractor.create') }}"><i class="fas fa-plus"></i> Create New Record</a>
      </x-slot:actions>
    @endcan

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>No.</th>
            <th>Full Name</th>
            <th>Area</th>
            <th class="d-none d-md-table-cell">Municipality</th>
            <th>Contractors</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($leadContractors as $leadContractor)
            <tr>
              <td>{{ $leadContractors->firstItem() + $loop->index }}</td>
              <td class="fw-bold">{{ $leadContractor->contractor_team_leader_full_name }}</td>
              <td>{{ $leadContractor->area }}</td>
              <td class="d-none d-md-table-cell">{{ $leadContractor->municipality }}</td>
              <td>{{ $leadContractor->contractors_count }}</td>
              <td>
                <div class="list-actions">
                  @can('change-meter-contractor-edit')
                    <a class="btn btn-sm btn-outline-warning" href="{{ route('change-meter-lead-contractor.edit', $leadContractor) }}" title="Edit"><i class="fas fa-edit"></i></a>
                  @endcan
                  @can('change-meter-contractor-delete')
                    <form method="POST" action="{{ route('change-meter-lead-contractor.destroy', $leadContractor) }}" data-delete-confirmation="Team Lead" data-record-name="{{ $leadContractor->contractor_team_leader_full_name }}">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                    </form>
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="6" message="No team leads found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection
