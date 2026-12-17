@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="Membership" icon="fa-id-card" :paginator="$members">
    <x-slot:actions>
      @can('membership-create')
        <a class="btn btn-success btn-sm" href="{{ route('membership.create') }}"><i class="fas fa-plus"></i> New Member</a>
      @endcan
    </x-slot:actions>

    <x-slot:filters>
      <x-list.search :action="route('membership.index')" :value="$searchText" placeholder="OR no., first or last name"
                     :clear-url="route('membership.index')" :is-filtered="$searchText !== '' || $statusFilter !== '' || $typeFilter !== ''">
        <div class="col-6 col-md-3 col-lg-2">
          <select class="form-select" name="status" onchange="this.form.submit()" aria-label="Status">
            <option value="">All status</option>
            @foreach (\App\Models\Membership::statusOptions() as $statusName)
              <option value="{{ $statusName }}" @selected($statusFilter === $statusName)>{{ $statusName }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-6 col-md-3 col-lg-2">
          <select class="form-select" name="type" onchange="this.form.submit()" aria-label="Member type">
            <option value="">All types</option>
            @foreach (\App\Models\Membership::typeOptions() as $typeName)
              <option value="{{ $typeName }}" @selected($typeFilter === $typeName)>{{ $typeName }}</option>
            @endforeach
          </select>
        </div>
      </x-list.search>
    </x-slot:filters>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>OR No.</th>
            <th>Name</th>
            <th class="d-none d-lg-table-cell">Address</th>
            <th class="d-none d-md-table-cell">Date of Birth</th>
            <th class="d-none d-md-table-cell">Type</th>
            <th>Status</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($members as $member)
            <tr>
              <td class="fw-bold text-nowrap">{{ $member->text('OR No') }}</td>
              <td>
                {{ $member->fullName() }}
                @if ($member->Joint && $member->text('Joint Name') !== '')
                  <div class="small text-muted">Joint: {{ $member->text('Joint Name') }}</div>
                @endif
              </td>
              <td class="d-none d-lg-table-cell">{{ $member->fullAddress() }}</td>
              <td class="d-none d-md-table-cell text-nowrap">{{ $member->DateBirth?->format('M d, Y') }}</td>
              <td class="d-none d-md-table-cell">{{ $member->text('MemType') }}</td>
              <td>
                @if ($member->text('Status') !== '')
                  <span class="badge bg-secondary text-wrap">{{ $member->text('Status') }}</span>
                @else
                  <span class="text-muted">—</span>
                @endif
              </td>
              <td>
                <div class="list-actions">
                  @can('membership-edit')
                    <a class="btn btn-sm btn-outline-warning" href="{{ route('membership.edit', $member) }}" title="Edit"><i class="fas fa-edit"></i></a>
                  @endcan
                  @can('membership-delete')
                    <form method="POST" action="{{ route('membership.destroy', $member) }}" data-delete-confirmation="Member" data-record-name="{{ $member->text('OR No') }}">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                    </form>
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="7" message="No members found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection
