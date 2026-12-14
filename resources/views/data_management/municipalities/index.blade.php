@extends('layouts.app')

@section('content')
<div class="container">
  <div class="card">
    <div class="card-header">
      <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <span class="fs-3">Municipality Management</span>
        <div class="d-flex flex-wrap gap-2">
          <a class="btn btn-success" href="{{ route('municipalities.create') }}">Create New Municipality</a>
        </div>
      </div>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-bordered align-middle">
          <tr>
            <th>No</th>
            <th>Municipality</th>
            <th>District</th>
            <th class="text-nowrap">Action</th>
          </tr>
          @forelse ($municipalities as $municipality)
            <tr>
              <td>{{ $municipalities->firstItem() + $loop->index }}</td>
              <td>{{ $municipality->municipality_name }}</td>
              <td>{{ $municipality->district?->district_name }}</td>
              <td>
                <div class="d-flex flex-wrap gap-1">
                  <a class="btn btn-primary" href="{{ route('municipalities.edit', $municipality) }}">Edit</a>
                  <form method="POST" action="{{ route('municipalities.destroy', $municipality) }}" data-delete-confirmation="Municipality" data-record-name="{{ $municipality->municipality_name }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="4" class="text-center text-muted">No municipalities found.</td>
            </tr>
          @endforelse
        </table>
      </div>
      <div id="pagination">{{ $municipalities->links() }}</div>
    </div>
  </div>
</div>
@endsection
