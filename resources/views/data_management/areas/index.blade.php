@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="Area Management" icon="fa-map" :paginator="$areas">
    <x-slot:actions>
      <a class="btn btn-success btn-sm" href="{{ route('areas.create') }}"><i class="fas fa-plus"></i> Create New Area</a>
    </x-slot:actions>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>No</th>
            <th>Name</th>
            <th>Feeders</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($areas as $area)
            <tr>
              <td>{{ $areas->firstItem() + $loop->index }}</td>
              <td class="fw-bold text-nowrap">{{ $area->name }}</td>
              <td>{{ $area->feeders->pluck('feeder_name')->implode(', ') }}</td>
              <td>
                <div class="list-actions">
                  <a class="btn btn-sm btn-outline-warning" href="{{ route('areas.edit', $area) }}" title="Edit"><i class="fas fa-edit"></i></a>
                  <form method="POST" action="{{ route('areas.destroy', $area) }}" data-delete-confirmation="Area" data-record-name="{{ $area->name }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="4" message="No areas found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection
