@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="Structure Management" icon="fa-sitemap" :paginator="$structures">
    @can('structure-create')
      <x-slot:actions>
        <a class="btn btn-success btn-sm" href="{{ route('structure.create') }}"><i class="fas fa-plus"></i> Create New Structure</a>
      </x-slot:actions>
    @endcan

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Code</th>
            <th>Remarks</th>
            <th>Items</th>
            <th>Status</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($structures as $structure)
            <tr>
              <td class="fw-bold">{{ $structure->structure_code }}</td>
              <td>{{ $structure->remarks }}</td>
              <td>{{ $structure->structure_items_count }}</td>
              <td>
                <span class="badge bg-{{ $structure->isActive() ? 'success' : 'secondary' }}">{{ $structure->isActive() ? 'Active' : 'Inactive' }}</span>
              </td>
              <td>
                <div class="list-actions">
                  @can('structure-edit')
                    <a class="btn btn-sm btn-outline-warning" href="{{ route('structure.edit', $structure) }}" title="Edit"><i class="fas fa-edit"></i></a>
                  @endcan
                  @can('structure-delete')
                    <form method="POST" action="{{ route('structure.destroy', $structure) }}" data-delete-confirmation="Structure" data-record-name="{{ $structure->structure_code }}">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                    </form>
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="5" message="No structures found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection
