@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="Municipality Management" icon="fa-city" :paginator="$municipalities">
    <x-slot:actions>
      <a class="btn btn-success btn-sm" href="{{ route('municipalities.create') }}"><i class="fas fa-plus"></i> Create New Municipality</a>
    </x-slot:actions>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>No</th>
            <th>Municipality</th>
            <th>District</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($municipalities as $municipality)
            <tr>
              <td>{{ $municipalities->firstItem() + $loop->index }}</td>
              <td class="fw-bold">{{ $municipality->municipality_name }}</td>
              <td>{{ $municipality->district?->district_name }}</td>
              <td>
                <div class="list-actions">
                  <a class="btn btn-sm btn-outline-warning" href="{{ route('municipalities.edit', $municipality) }}" title="Edit"><i class="fas fa-edit"></i></a>
                  <form method="POST" action="{{ route('municipalities.destroy', $municipality) }}" data-delete-confirmation="Municipality" data-record-name="{{ $municipality->municipality_name }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="4" message="No municipalities found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection
