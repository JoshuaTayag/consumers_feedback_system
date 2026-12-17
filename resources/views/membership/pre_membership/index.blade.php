@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="Pre-membership Seminar" icon="fa-chalkboard-teacher" :paginator="$preMembers">
    <x-slot:actions>
      @can('pre-membership-create')
        <a class="btn btn-success btn-sm" href="{{ route('pre_membership_create') }}"><i class="fas fa-plus"></i> New Attendee</a>
      @endcan
    </x-slot:actions>

    <x-slot:filters>
      <x-list.search :action="route('pre_membership_index')" :value="$searchText" placeholder="First name, last name or conductor"
                     :clear-url="route('pre_membership_index')" :is-filtered="$searchText !== '' || $placeFilter !== '' || $conductorFilter !== ''">
        <div class="col-12 col-md-5 col-lg-3">
          <select class="form-select" name="place" onchange="this.form.submit()" aria-label="Place conducted">
            <option value="">All places</option>
            @foreach (config('membership.pms_places') as $placeName)
              <option value="{{ $placeName }}" @selected($placeFilter === $placeName)>{{ $placeName }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-12 col-md-5 col-lg-3">
          <select class="form-select" name="conductor" onchange="this.form.submit()" aria-label="PMS conductor">
            <option value="">All conductors</option>
            @foreach (config('membership.pms_conductors') as $conductorName)
              <option value="{{ $conductorName }}" @selected($conductorFilter === $conductorName)>{{ $conductorName }}</option>
            @endforeach
          </select>
        </div>
      </x-list.search>
    </x-slot:filters>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Name</th>
            <th class="d-none d-lg-table-cell">Address</th>
            <th class="d-none d-md-table-cell">Date of Birth</th>
            <th>Seminar</th>
            <th class="d-none d-md-table-cell">Conductor</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($preMembers as $preMember)
            <tr>
              <td>
                {{ $preMember->last_name }}, {{ $preMember->first_name }} {{ $preMember->middle_name }}
                <div class="small text-muted">
                  {{ $preMember->membershipKind() }}@if ($preMember->joint && $preMember->spouse) · {{ $preMember->spouse }}@endif
                </div>
              </td>
              <td class="d-none d-lg-table-cell">{{ $preMember->fullAddress() }}</td>
              <td class="d-none d-md-table-cell text-nowrap">{!! $preMember->hasPlaceholderDateOfBirth() ? '<span class="text-muted">Not recorded</span>' : e($preMember->date_of_birth?->format('M d, Y')) !!}</td>
              <td>
                <div class="text-nowrap">{{ $preMember->date_and_time_conducted?->format('M d, Y h:i A') }}</div>
                <div class="small text-muted">{{ $preMember->place_conducted }}</div>
              </td>
              <td class="d-none d-md-table-cell">{{ $preMember->pms_conductor }}</td>
              <td>
                <div class="list-actions">
                  @can('pre-membership-edit')
                    <a class="btn btn-sm btn-outline-warning" href="{{ route('pre_membership_edit', $preMember) }}" title="Edit"><i class="fas fa-edit"></i></a>
                  @endcan
                  @can('pre-membership-delete')
                    <form method="POST" action="{{ route('preMembershipDestroy', $preMember) }}" data-delete-confirmation="Pre-membership record" data-record-name="{{ $preMember->fullName() }}">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                    </form>
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="6" message="No pre-membership records found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection
