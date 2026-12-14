@extends('layouts.app')

@section('content')
<div class="container">
  <div class="card">
    <div class="card-header">
      <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <span class="fs-3">Structure Management</span>
        @can('structure-create')
          <a class="btn btn-success" href="{{ route('structure.create') }}">Create New Structure</a>
        @endcan
      </div>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-bordered align-middle">
          <tr>
            <th>Code</th>
            <th>Remarks</th>
            <th>Items</th>
            <th>Status</th>
            <th class="text-nowrap">Action</th>
          </tr>
          @forelse ($structures as $structure)
            <tr>
              <td>{{ $structure->structure_code }}</td>
              <td>{{ $structure->remarks }}</td>
              <td>{{ $structure->structure_items_count }}</td>
              <td>
                <span class="badge bg-{{ $structure->isActive() ? 'success' : 'secondary' }}">{{ $structure->isActive() ? 'Active' : 'Inactive' }}</span>
              </td>
              <td>
                <div class="d-flex flex-wrap gap-1">
                  @can('structure-edit')
                    <a class="btn btn-primary" href="{{ route('structure.edit', $structure) }}">Edit</a>
                  @endcan
                  @can('structure-delete')
                    <form method="POST" action="{{ route('structure.destroy', $structure) }}" data-delete-confirmation="Structure" data-record-name="{{ $structure->structure_code }}">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="text-center text-muted">No structures found.</td>
            </tr>
          @endforelse
        </table>
      </div>
      <div id="pagination">{{ $structures->links() }}</div>
    </div>
  </div>
</div>
@endsection
