@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  <x-form.page-header icon="fa-id-card" title="Edit Member" :back-url="route('membership.index')" :subtitle="'OR No. '.$member->text('OR No')" />

  <form action="{{ route('membership.update', $member) }}" method="POST">
    @csrf
    @method('PUT')
    @include('membership._form')
    <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
      <button type="submit" class="btn ui-btn-cta"><i class="fas fa-check me-1"></i> Update Member</button>
    </div>
  </form>
</div>
@endsection

@section('script')
  @include('partials.address-scripts')
  <script>
    $(function () {
      $('#joint').on('change', function () {
        $('#spouse_col').toggleClass('d-none', ! this.checked);
        $('#spouse').prop('required', this.checked);
      });
    });
  </script>
@endsection

@section('style')
  <link rel="stylesheet" href="{{ asset('css/ui-form-design.css') }}">
@endsection
