@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  <x-form.page-header icon="fa-chalkboard-teacher" title="Edit Pre-membership Attendee" :back-url="route('pre_membership_index')" :subtitle="$preMember->fullName()" />

  <form action="{{ route('preMembershipUpdate', $preMember) }}" method="POST">
    @csrf
    @method('PUT')
    @include('membership.pre_membership._form')
    <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
      <button type="submit" class="btn ui-btn-cta"><i class="fas fa-check me-1"></i> Update Attendee</button>
    </div>
  </form>
</div>
@endsection

@section('script')
  @include('partials.address-scripts')
  <script>
    $(function () {
      $('.membership-kind').on('change', function () {
        const isJoint = $('.membership-kind:checked').val() === '{{ \App\Http\Requests\Membership\PreMembershipRequest::KIND_JOINT }}';
        $('#spouse_col').toggleClass('d-none', ! isJoint);
        $('#spouse').prop('required', isJoint);
      });
    });
  </script>
@endsection

@section('style')
  <link rel="stylesheet" href="{{ asset('css/ui-form-design.css') }}">
@endsection
