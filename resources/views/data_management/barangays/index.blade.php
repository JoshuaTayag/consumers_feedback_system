@extends('layouts.app')

@section('content')
<div class="container">
  <div class="card">
    <div class="card-header">
      <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <span class="fs-3">Barangay Management</span>
        <div class="d-flex flex-wrap gap-2">
          <a class="btn btn-success" href="{{ route('barangays.create') }}">Create New Barangay</a>
          <a class="btn btn-success" href="{{ route('barangays.exportCsv') }}">Export to CSV</a>
        </div>
      </div>
    </div>
    <div class="card-body">
      <form method="GET" action="{{ route('barangays.index') }}" class="mb-3">
        <div class="row g-2 align-items-end">
          <div class="col-12 col-md-8 col-lg-5">
            <input
              type="text"
              class="form-control"
              id="barangay"
              name="barangay"
              placeholder="Enter barangay name"
              value="{{ request('barangay') }}">
          </div>
          <div class="col-12 col-md-4 col-lg-auto d-flex gap-2">
            <button type="submit" class="btn btn-info">Filter</button>
            <a href="{{ route('barangays.index') }}" class="btn btn-outline-secondary">Clear</a>
          </div>
        </div>
      </form>
      <div class="table-responsive">
        <table class="table table-bordered align-middle">
          <tr>
            <th>No</th>
            <th>Barangay</th>
            <th>Municipality</th>
            <th class="text-nowrap">Action</th>
          </tr>
          @forelse ($barangays as $barangay)
            <tr>
              <td>{{ $barangays->firstItem() + $loop->index }}</td>
              <td>{{ $barangay->barangay_name }}</td>
              <td>{{ $barangay->municipality?->municipality_name }}</td>
              <td>
                <div class="d-flex flex-wrap gap-1">
                  <a class="btn btn-primary" href="{{ route('barangays.edit', $barangay) }}">Edit</a>
                  <form method="POST" action="{{ route('barangays.destroy', $barangay) }}" data-delete-confirmation="Barangay" data-record-name="{{ $barangay->barangay_name }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="4" class="text-center text-muted">No barangays found.</td>
            </tr>
          @endforelse
        </table>
      </div>
      <div id="pagination">{{ $barangays->links() }}</div>
    </div>
  </div>
</div>
@endsection
