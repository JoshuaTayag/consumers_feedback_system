@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="Barangay Management" icon="fa-map-marker-alt" :paginator="$barangays">
    <x-slot:actions>
      <a class="btn btn-outline-secondary btn-sm" href="{{ route('barangays.exportCsv') }}"><i class="fas fa-file-csv"></i> Export to CSV</a>
      <a class="btn btn-success btn-sm" href="{{ route('barangays.create') }}"><i class="fas fa-plus"></i> Create New Barangay</a>
    </x-slot:actions>

    <x-slot:filters>
      <x-list.search :action="route('barangays.index')" name="barangay" :value="request('barangay')"
                     placeholder="Barangay name" :clear-url="route('barangays.index')" :is-filtered="request()->filled('barangay')" />
    </x-slot:filters>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>No</th>
            <th>Barangay</th>
            <th>Municipality</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($barangays as $barangay)
            <tr>
              <td>{{ $barangays->firstItem() + $loop->index }}</td>
              <td class="fw-bold">{{ $barangay->barangay_name }}</td>
              <td>{{ $barangay->municipality?->municipality_name }}</td>
              <td>
                <div class="list-actions">
                  <a class="btn btn-sm btn-outline-warning" href="{{ route('barangays.edit', $barangay) }}" title="Edit"><i class="fas fa-edit"></i></a>
                  <form method="POST" action="{{ route('barangays.destroy', $barangay) }}" data-delete-confirmation="Barangay" data-record-name="{{ $barangay->barangay_name }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="4" message="No barangays found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection
